<?php

namespace app\common\command;

use app\common\service\LogQueue;
use think\console\Command;
use think\console\Input;
use think\console\input\Option;
use think\console\Output;
use think\facade\Db;

class ConsumeApiLog extends Command
{
    protected function configure(): void
    {
        $this->setName('consume-api-log')
            ->addOption('once', null, Option::VALUE_NONE, '只消费一轮后退出')
            ->addOption('limit', null, Option::VALUE_OPTIONAL, '单轮最多消费条数', 500)
            ->setDescription('消费 Redis 调用日志队列并批量落库');
    }

    protected function execute(Input $input, Output $output): int
    {
        $once  = (bool)$input->getOption('once');
        $limit = (int)$input->getOption('limit');
        $output->writeln('consume-api-log started');
        do {
            try {
                $rows = LogQueue::popBatch($limit);
            } catch (\Throwable $e) {
                $output->writeln('redis error: ' . $e->getMessage());
                if ($once) return 1;
                sleep(3);
                continue;
            }
            if (!empty($rows)) {
                try {
                    Db::name('api_log')->insertAll($rows);
                    $output->writeln('inserted ' . count($rows));
                } catch (\Throwable $e) {
                    $output->writeln('insert failed: ' . $e->getMessage());
                }
            } elseif (!$once) {
                sleep(1);
            }
        } while (!$once);
        return 0;
    }
}
