<?php

namespace App\Controllers;

use App\Libraries\OmnichannelService;
use App\Models\OmnichannelMessageModel;

class OmnichannelController extends BaseController
{
    public function contact()
    {
        $store = store_profile_cached();

        return view('public/contact', [
            'title'     => 'Hubungi Kami & Live Support - ' . $store['store_name'],
            'pageTitle' => 'Hubungi ' . $store['store_name'],
            'store'     => $store,
        ]);
    }

    public function submitContact()
    {
        $res = (new OmnichannelService())->submitPublicContact($this->request);

        return redirect()->to(site_url('kontak'))
            ->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function liveChatPoll()
    {
        $svc        = new OmnichannelService();
        $isCustomer = session()->get('is_logged_in') && session()->get('user_role') === 'customer';
        $userId     = $isCustomer ? (int) session('user_id') : null;
        $token      = $svc->ensureLiveChatToken();

        $rows = (new OmnichannelMessageModel())->getLiveChatThread($userId, $token, 40);
        $list = array_map(static fn (array $r) => [
            'id'        => (int) $r['id'],
            'direction' => $r['direction'],
            'sender'    => $r['sender_name'],
            'message'   => $r['message'],
            'time_fmt'  => indo_date($r['created_at'] ?? null, true),
        ], $rows);

        return $this->response->setJSON([
            'ok'        => true,
            'messages'  => $list,
            'csrf_hash' => csrf_hash(),
        ]);
    }

    public function liveChatSend()
    {
        $res = (new OmnichannelService())->sendLiveChat($this->request);

        return $this->response->setStatusCode($res['ok'] ? 200 : 422)->setJSON([
            'ok'        => $res['ok'],
            'message'   => $res['message'] ?? 'Pesan terkirim.',
            'csrf_hash' => csrf_hash(),
        ]);
    }
}
