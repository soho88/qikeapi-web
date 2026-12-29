<?php

namespace app\common\command;

use app\admin\model\ApiConfig as ApiConfigModel;
use think\console\Command;
use think\console\Input;
use think\console\Output;
use think\facade\Db;

class CleanApiLog extends Command
{
    protected function configure(): void
    {
        $this->setName('clean-api-log')->setDescription('按配置清理过期调用日志');
    }

    protected function execute(Input $input, Output $output): int
    {
        $days = (int)ApiConfigModel::where(['group' => 'base', 'name' => 'api_log_keep_days'])->value('value');
        if ($days <= 0) {
            $output->writeln('api_log_keep_days <= 0, skipped');
            return 0;
        }
        $before = time() - $days * 86400;
        $total  = 0;
        do {
            $count = Db::name('api_log')->where('create_time', '<', $before)->limit(2000)->delete();
            $total += $count;
        } while ($count > 0);
        $output->writeln('deleted ' . $total . ' api logs');
        return 0;
    }
}
