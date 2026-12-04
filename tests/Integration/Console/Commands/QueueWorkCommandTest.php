<?php

declare(strict_types=1);

/*
 * This file is part of Ymir Laravel Bridge.
 *
 * (c) Carl Alexander <support@ymirapp.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Ymir\Bridge\Laravel\Tests\Integration\Console\Commands;

use Aws\Sqs\SqsClient;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Queue\Connectors\ConnectorInterface;
use Illuminate\Queue\Failed\FailedJobProviderInterface;
use Illuminate\Queue\SqsQueue;
use Illuminate\Queue\WorkerOptions;
use Ymir\Bridge\Laravel\Queue\SqsJob;
use Ymir\Bridge\Laravel\Queue\Worker;
use Ymir\Bridge\Laravel\Tests\TestCase;

class QueueWorkCommandTest extends TestCase
{
    protected function setUp(): void
    {
        putenv('LAMBDA_TASK_ROOT=/var/task');
        putenv('YMIR_ENVIRONMENT=testing');

        parent::setUp();

        $this->app->bind(Worker::class, fn () => \Mockery::mock(Worker::class));
    }

    protected function tearDown(): void
    {
        putenv('LAMBDA_TASK_ROOT');
        putenv('YMIR_ENVIRONMENT');

        parent::tearDown();
    }

    public function testHandleFailsIfConnectionIsNotSqs(): void
    {
        $this->app['config']->set('queue.connections.not-sqs', ['driver' => 'sync']);

        $this->artisan('ymir:queue:work', ['--connection' => 'not-sqs', '--message' => base64_encode(json_encode(['foo' => 'bar']))])
             ->assertExitCode(1)
             ->expectsOutput('Connection [not-sqs] must be an SQS connection');
    }

    public function testHandleFailsIfJobCannotBeReleasedAfterException(): void
    {
        $sendException = new \RuntimeException('Throttled');
        $failedJobProvider = \Mockery::mock(FailedJobProviderInterface::class);
        $failedJobProvider->shouldNotReceive('log');

        $sqs = \Mockery::mock(SqsClient::class);
        $sqs->shouldReceive('sendMessage')->once()->andThrow($sendException);
        $sqs->shouldNotReceive('deleteMessage');

        $this->assertSame([$sendException], $this->runFailingJob(new \RuntimeException('job failed'), $failedJobProvider, $sqs, 3, 1));
    }

    public function testHandleFailsIfMessageCannotBeDecoded(): void
    {
        $this->artisan('ymir:queue:work', ['--message' => 'invalid-base64'])
             ->assertExitCode(1)
             ->expectsOutput('Unable to decode the SQS message');
    }

    public function testHandleFailsIfMessageIsMissing(): void
    {
        $this->artisan('ymir:queue:work')
             ->assertExitCode(1)
             ->expectsOutput('The "--message" option is required');
    }

    public function testHandleFailsIfOverflowConfigurationIsNotAnArray(): void
    {
        $connector = $this->createMock(ConnectorInterface::class);
        $connector->expects($this->never())->method('connect');

        $this->app['queue']->extend('sqs', fn (): ConnectorInterface => $connector);

        $this->app['config']->set('queue.connections.sqs', ['driver' => 'sqs', 'overflow' => []]);
        $this->app['config']->set('queue.connections.custom', ['driver' => 'sqs', 'overflow' => 'invalid']);

        $this->artisan('ymir:queue:work', ['--connection' => 'custom', '--message' => base64_encode(json_encode(['foo' => 'bar']))])
             ->assertExitCode(1)
             ->expectsOutput('The "overflow" configuration for connection [custom] must be an array');
    }

    public function testHandleFailsIfQueueUrlCannotBeResolved(): void
    {
        $sqs = \Mockery::mock(SqsClient::class);
        $queue = \Mockery::mock(SqsQueue::class);
        $queue->shouldReceive('getSqs')->andReturn($sqs);
        $queue->shouldReceive('setConnectionName')->andReturnSelf();
        $queue->shouldReceive('setContainer');
        $queue->shouldReceive('setConfig');

        $connector = \Mockery::mock(ConnectorInterface::class);
        $connector->shouldReceive('connect')->andReturn($queue);

        $this->app['queue']->extend('sqs', fn () => $connector);

        $this->app['config']->set('queue.connections.sqs', ['driver' => 'sqs']);

        $message = base64_encode(json_encode(['foo' => 'bar']));

        $this->artisan('ymir:queue:work', ['--message' => $message])
             ->assertExitCode(1)
             ->expectsOutput('Unable to resolve queue URL');
    }

    public function testHandleReleasesJobAfterException(): void
    {
        $jobException = new \RuntimeException('job failed');
        $failedJobProvider = \Mockery::mock(FailedJobProviderInterface::class);
        $failedJobProvider->shouldNotReceive('log');

        $sqs = \Mockery::mock(SqsClient::class);
        $sqs->shouldReceive('sendMessage')
            ->once()
            ->with(\Mockery::on(fn (array $message): bool => 'https://sqs.us-east-1.amazonaws.com/123456789012/queue-name' === $message['QueueUrl']
                && 1 === json_decode($message['MessageBody'], true)['attempts']))
            ->ordered();
        $sqs->shouldReceive('deleteMessage')
            ->once()
            ->with(['QueueUrl' => 'https://sqs.us-east-1.amazonaws.com/123456789012/queue-name', 'ReceiptHandle' => 'handle'])
            ->ordered();

        $this->assertSame([$jobException], $this->runFailingJob($jobException, $failedJobProvider, $sqs, 3));
    }

    public function testHandleReportsFailedJobStorageErrorWithoutHidingJobException(): void
    {
        $jobException = new \RuntimeException('job failed');
        $storageException = new \RuntimeException('failed job storage is unavailable');
        $failedJobProvider = \Mockery::mock(FailedJobProviderInterface::class);
        $failedJobProvider->shouldReceive('log')->once()->andThrow($storageException);

        $this->assertSame([$storageException, $jobException], $this->runFailingJob($jobException, $failedJobProvider));
    }

    public function testHandleRunsWorkerWithSqsJob(): void
    {
        $this->runWorkerWithConnectionConfiguration(['driver' => 'sqs']);
    }

    public function testHandleRunsWorkerWithSqsJobIfOverflowConfigurationIsNull(): void
    {
        $this->runWorkerWithConnectionConfiguration(['driver' => 'sqs', 'overflow' => null]);
    }

    public function testHandleStoresJobThatRanOutOfAttemptsInFailedJobStorage(): void
    {
        $jobException = new \RuntimeException('job failed');
        $failedJobProvider = \Mockery::mock(FailedJobProviderInterface::class);
        $failedJobProvider->shouldReceive('log')->once()->with('sqs', 'https://sqs.us-east-1.amazonaws.com/123456789012/queue-name', $this->createFailingJobBody(), $jobException);

        $this->assertSame([$jobException], $this->runFailingJob($jobException, $failedJobProvider));
    }

    private function createFailingJobBody(int $maxTries = 1): string
    {
        return json_encode(['uuid' => 'uuid', 'displayName' => 'failing-job', 'job' => 'failing-job', 'maxTries' => $maxTries, 'data' => [], 'attempts' => 0]);
    }

    private function runFailingJob(\Throwable $jobException, FailedJobProviderInterface $failedJobProvider, ?SqsClient $sqs = null, int $maxTries = 1, int $exitCode = 0): array
    {
        $reported = [];

        $exceptionHandler = \Mockery::mock(ExceptionHandler::class)->shouldIgnoreMissing();
        $exceptionHandler->shouldReceive('report')->andReturnUsing(function (\Throwable $exception) use (&$reported): void {
            $reported[] = $exception;
        });

        $handler = \Mockery::mock();
        $handler->shouldReceive('fire')->once()->andThrow($jobException);

        if (!$sqs instanceof SqsClient) {
            $sqs = \Mockery::mock(SqsClient::class);
            $sqs->shouldReceive('deleteMessage')->once()->with(['QueueUrl' => 'https://sqs.us-east-1.amazonaws.com/123456789012/queue-name', 'ReceiptHandle' => 'handle']);
        }

        $queue = \Mockery::mock(SqsQueue::class);
        $queue->shouldReceive('getSqs')->andReturn($sqs);
        $queue->shouldReceive('setConnectionName')->andReturnSelf();
        $queue->shouldReceive('setContainer');
        $queue->shouldReceive('setConfig');

        $connector = \Mockery::mock(ConnectorInterface::class);
        $connector->shouldReceive('connect')->andReturn($queue);

        $this->app['queue']->extend('sqs', fn () => $connector);
        $this->app['config']->set('queue.connections.sqs', ['driver' => 'sqs']);
        $this->app->instance(ExceptionHandler::class, $exceptionHandler);
        $this->app->instance('failing-job', $handler);
        $this->app->instance('queue.failer', $failedJobProvider);
        $this->app->instance(Worker::class, new Worker($this->app['queue'], $this->app['events'], $exceptionHandler, fn (): bool => false));

        $message = base64_encode(json_encode([
            'messageId' => 'id',
            'receiptHandle' => 'handle',
            'body' => $this->createFailingJobBody($maxTries),
            'attributes' => ['ApproximateReceiveCount' => '1'],
            'messageAttributes' => [],
            'eventSourceARN' => 'arn:aws:sqs:us-east-1:123456789012:queue-name',
        ]));

        $this->artisan('ymir:queue:work', ['--message' => $message])
             ->assertExitCode($exitCode);

        return $reported;
    }

    private function runWorkerWithConnectionConfiguration(array $configuration): void
    {
        $sqs = \Mockery::mock(SqsClient::class);
        $queue = \Mockery::mock(SqsQueue::class);
        $queue->shouldReceive('getSqs')->andReturn($sqs);
        $queue->shouldReceive('setConnectionName')->andReturnSelf();
        $queue->shouldReceive('setContainer');
        $queue->shouldReceive('setConfig');

        $connector = \Mockery::mock(ConnectorInterface::class);
        $connector->shouldReceive('connect')->andReturn($queue);

        $this->app['queue']->extend('sqs', fn () => $connector);

        $this->app['config']->set('queue.connections.sqs', $configuration);

        $messageData = [
            'messageId' => 'id',
            'receiptHandle' => 'handle',
            'body' => 'body',
            'attributes' => ['attr'],
            'messageAttributes' => ['msgAttr'],
            'eventSourceARN' => 'arn:aws:sqs:us-east-1:123456789012:queue-name',
        ];
        $message = base64_encode(json_encode($messageData));

        $worker = \Mockery::mock(Worker::class);
        $worker->shouldReceive('runSqsJob')
               ->once()
               ->with(
                   \Mockery::type(SqsJob::class),
                   'sqs',
                   \Mockery::on(function (WorkerOptions $options): bool {
                       $this->assertIsInt($options->backoff);
                       $this->assertIsInt($options->timeout);
                       $this->assertIsInt($options->maxTries);
                       $this->assertIsBool($options->force);

                       return true;
                   })
               );

        $this->app->instance(Worker::class, $worker);

        $this->artisan('ymir:queue:work', ['--message' => $message])
             ->assertExitCode(0);
    }
}
