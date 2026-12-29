<?php

namespace app\admin\controller\api;

use app\admin\model\ApiTicket as ApiTicketModel;
use app\admin\model\ApiTicketReply as ApiTicketReplyModel;
use app\admin\model\User as UserModel;
use app\admin\service\annotation\ControllerAnnotation;
use app\admin\service\annotation\NodeAnnotation;
use app\common\controller\AdminController;
use app\Request;
use think\App;
use think\facade\Db;
use think\response\Json;

#[ControllerAnnotation(title: '工单管理')]
class Ticket extends AdminController
{
    public function __construct(App $app)
    {
        parent::__construct($app);
        $this->model = new ApiTicketModel();
    }

    #[NodeAnnotation(title: '详情', auth: true)]
    public function detail($id = 0): Json
    {
        $ticket = $this->model->find($id);
        empty($ticket) && $this->error('工单不存在');

        $replies = ApiTicketReplyModel::where('ticket_id', $id)->order('id asc')->select();
        $chat    = '';
        $chat   .= '<div class="tk-msg me"><div class="tk-meta">用户 · ' . htmlspecialchars((string)$ticket->create_text) . '</div><div class="tk-bubble">'
            . nl2br(htmlspecialchars((string)$ticket->title)) . '</div></div>';
        $userNameMap = [];
        foreach ($replies as $reply) {
            $uid = (int)$reply->user_id;
            if (!isset($userNameMap[$uid])) {
                $userNameMap[$uid] = (string)UserModel::where('id', $uid)->value('username');
            }
            $isAdmin = (int)$reply->is_admin === 1;
            $name    = $isAdmin ? '管理员' : ($userNameMap[$uid] ?: '用户');
            $time    = is_numeric($reply->create_time) ? date('Y-m-d H:i:s', (int)$reply->create_time) : (string)$reply->create_time;
            $chat   .= '<div class="tk-msg ' . ($isAdmin ? 'admin' : 'me') . '"><div class="tk-meta">' . htmlspecialchars($name) . ' · ' . htmlspecialchars($time) . '</div>'
                . '<div class="tk-bubble">' . nl2br(htmlspecialchars((string)$reply->content)) . '</div></div>';
        }

        return json([
            'code' => 1,
            'msg'  => 'ok',
            'data' => [
                'id'            => $ticket->id,
                'title'         => $ticket->title,
                'user'          => $ticket->username,
                'category_text' => $ticket->category_text,
                'priority_text' => $ticket->priority_text,
                'status_text'   => $ticket->status_text,
                'reply_count'   => $ticket->reply_count,
                'create_text'   => $ticket->create_text,
                'status'        => (int)$ticket->status,
                'chat'          => $chat,
            ],
        ]);
    }

    #[NodeAnnotation(title: '回复', auth: true)]
    public function reply(): void
    {
        $this->checkPostRequest();
        $id      = (int)$this->request->post('id', 0);
        $content = trim((string)$this->request->post('content', ''));
        if ($content === '') $this->error('请输入回复内容');
        if (mb_strlen($content) > 2000) $this->error('回复内容不能超过 2000 字');

        $ticket = $this->model->find($id);
        empty($ticket) && $this->error('工单不存在');
        if ((int)$ticket->status === 3) $this->error('该工单已关闭，无法回复');

        try {
            Db::transaction(function () use ($ticket, $content) {
                (new ApiTicketReplyModel())->save([
                    'ticket_id' => $ticket->id,
                    'user_id'   => $this->adminUid,
                    'is_admin'  => 1,
                    'content'   => $content,
                ]);
                $ticket->save([
                    'reply_count'     => (int)$ticket->reply_count + 1,
                    'last_reply_time' => time(),
                    'status'          => 2,
                ]);
            });
        } catch (\Throwable $e) {
            $this->error('回复失败：' . $e->getMessage());
        }
        $this->success('回复成功');
    }

    #[NodeAnnotation(title: '关闭', auth: true)]
    public function close(): void
    {
        $this->checkPostRequest();
        $ticket = $this->model->find((int)$this->request->post('id', 0));
        empty($ticket) && $this->error('工单不存在');
        try {
            $ticket->save(['status' => 3]);
        } catch (\Throwable $e) {
            $this->error('关闭失败：' . $e->getMessage());
        }
        $this->success('工单已关闭');
    }

    #[NodeAnnotation(title: '删除', auth: true)]
    public function delete(Request $request): void
    {
        $this->checkPostRequest();
        $id = $this->request->param('id');
        if (is_array($id)) $ids = array_map('intval', $id); else $ids = [(int)$id];
        if (empty($ids)) $this->error('请选择要删除的数据');
        try {
            Db::transaction(function () use ($ids) {
                ApiTicketReplyModel::whereIn('ticket_id', $ids)->delete();
                $this->model->whereIn('id', $ids)->delete();
            });
        } catch (\Throwable $e) {
            $this->error('删除失败：' . $e->getMessage());
        }
        $this->success('删除成功');
    }
}
