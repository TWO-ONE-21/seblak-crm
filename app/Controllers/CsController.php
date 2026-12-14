<?php

namespace App\Controllers;

use App\Libraries\AutomationService;
use App\Libraries\ComplaintService;
use App\Libraries\CustomerCrmService;
use App\Libraries\OmnichannelService;
use App\Models\ActivityLogModel;
use App\Models\InteractionModel;
use App\Models\OrderModel;
use App\Models\UserModel;

class CsController extends BaseController
{
    public function dashboard()
    {
        (new AutomationService())->runDailyAutomation(false);

        $db    = db_connect();
        $store = store_profile_cached();

        $totalCustomers = (int) (new UserModel())->where('role', 'customer')->where('is_active', 1)->countAllResults();
        $pendingOrders  = (int) (new OrderModel())->whereIn('status', ['pending', 'processing', 'ready_for_pickup', 'delivering'])->countAllResults();
        $openComplaints = $db->tableExists('complaints')
            ? (int) $db->table('complaints')->whereIn('status', ['terbuka', 'diproses'])->countAllResults()
            : 0;
        $unreadInbox = $db->tableExists('omnichannel_messages')
            ? (int) $db->table('omnichannel_messages')->where('status', 'unread')->where('direction', 'inbound')->countAllResults()
            : 0;

        $recentLogs = (new ActivityLogModel())->getFiltered(['actor_role' => 'cs'], 8);

        return view('cs/dashboard', [
            'title'          => 'Dashboard CS / Sales - ' . $store['store_name'],
            'pageTitle'      => 'Dashboard CS & Layanan Pelanggan',
            'store'          => $store,
            'totalCustomers' => $totalCustomers,
            'pendingOrders'  => $pendingOrders,
            'openComplaints' => $openComplaints,
            'unreadInbox'    => $unreadInbox,
            'recentLogs'     => $recentLogs,
        ]);
    }

    public function activityLogs()
    {
        $data = (new ActivityLogModel())->buildFilterViewData($this->request->getGet());

        return view('shared/activity_logs', array_merge($data, [
            'title'     => 'Log Aktivitas Keamanan - CS',
            'pageTitle' => 'Log Aktivitas & Audit Keamanan',
            'roleBase'  => 'cs',
        ]));
    }

    public function customers()
    {
        $data = (new CustomerCrmService())->getCustomersPageData($this->request->getGet());

        return view('shared/customers_manage', array_merge($data, [
            'title'     => 'Data Pelanggan - CS / Sales',
            'pageTitle' => 'Manajemen Data Pelanggan (Baru / Loyal / VIP)',
            'baseRoute' => 'cs',
        ]));
    }

    public function customerDetail(int $id)
    {
        $detail = (new CustomerCrmService())->getCustomerDetailData($id);
        if (! $detail) {
            return redirect()->to(site_url('cs/pelanggan'))->with('error', 'Data pelanggan tidak ditemukan.');
        }

        return view('shared/customer_detail', array_merge($detail, [
            'title'     => 'Detail Pelanggan - ' . $detail['customer']['name'],
            'pageTitle' => 'Profil 360° Pelanggan & Jejak Interaksi',
            'baseRoute' => 'cs',
            'channels'  => InteractionModel::CHANNELS,
            'intTypes'  => InteractionModel::TYPES,
        ]));
    }

    public function addCustomer()
    {
        $res = (new CustomerCrmService())->saveCustomer($this->request, null);
        return redirect()->to(site_url('cs/pelanggan'))->withInput()
            ->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function updateCustomer(int $id)
    {
        $res = (new CustomerCrmService())->saveCustomer($this->request, $id);
        return redirect()->back()->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function deleteCustomer(int $id)
    {
        $res = (new CustomerCrmService())->deleteCustomer($id);
        return redirect()->to(site_url('cs/pelanggan'))
            ->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function interactions()
    {
        $filters = [
            'channel' => trim((string) ($this->request->getGet('channel') ?? '')),
            'type'    => trim((string) ($this->request->getGet('type') ?? '')),
            'status'  => trim((string) ($this->request->getGet('status') ?? '')),
            'q'       => trim((string) ($this->request->getGet('q') ?? '')),
        ];

        return view('shared/interactions', [
            'title'        => 'Log Interaksi Pelanggan - CS / Sales',
            'pageTitle'    => 'Manajemen Interaksi & Komunikasi Pelanggan',
            'baseRoute'    => 'cs',
            'interactions' => (new InteractionModel())->getList($filters),
            'customers'    => (new UserModel())->getCustomers(),
            'channels'     => InteractionModel::CHANNELS,
            'types'        => InteractionModel::TYPES,
            'statuses'     => InteractionModel::STATUS_META,
            'filters'      => $filters,
        ]);
    }

    public function addInteraction()
    {
        $res = (new CustomerCrmService())->recordInteraction($this->request, (int) session('user_id'));
        return redirect()->back()->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function updateInteractionStatus(int $id)
    {
        $res = (new CustomerCrmService())->updateInteractionStatus($id, (string) $this->request->getPost('status'));
        return redirect()->back()->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function pipeline()
    {
        $data = (new CustomerCrmService())->getPipelineBoardData($this->request->getGet('q'));

        return view('shared/pipeline', array_merge($data, [
            'title'     => 'Sales Pipeline - CS / Sales',
            'pageTitle' => 'Sales Pipeline (Prospek → Negosiasi → Deal → Loyal)',
            'baseRoute' => 'cs',
        ]));
    }

    public function movePipeline(int $id)
    {
        $notes = $this->request->getPost('pipeline_notes');
        $res   = (new CustomerCrmService())->movePipelineStage(
            $id,
            (string) $this->request->getPost('pipeline_stage'),
            $notes !== null ? (string) $notes : null
        );
        return redirect()->back()->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function complaints()
    {
        $data = (new ComplaintService())->getManageListData($this->request->getGet());

        return view('shared/complaints_manage', array_merge($data, [
            'title'     => 'Manajemen Komplain - CS / Sales',
            'pageTitle' => 'Tiket Komplain & Dukungan Pelanggan',
            'baseRoute' => 'cs',
        ]));
    }

    public function addComplaint()
    {
        $res = (new ComplaintService())->createCrossChannelTicket($this->request, (int) session('user_id'));
        return redirect()->to(site_url('cs/komplain'))->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function complaintDetail(int $id)
    {
        $data = (new ComplaintService())->getDetailViewData($id);
        if (! $data) {
            return redirect()->to(site_url('cs/komplain'))->with('error', 'Tiket komplain tidak ditemukan.');
        }

        return view('shared/complaint_detail', array_merge($data, [
            'title'     => 'Tiket ' . $data['ticket']['ticket_code'] . ' - CS',
            'pageTitle' => 'Penanganan Tiket ' . $data['ticket']['ticket_code'],
            'baseRoute' => 'cs',
        ]));
    }

    public function replyComplaint(int $id)
    {
        $res = (new ComplaintService())->addReply(
            $id,
            (int) session('user_id'),
            'cs',
            (string) $this->request->getPost('message'),
            (string) ($this->request->getPost('channel') ?: 'web'),
            $this->request->getPost('next_status') ?: null
        );

        return redirect()->to(site_url('cs/komplain/' . $id))->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function updateComplaintStatus(int $id)
    {
        $res = (new ComplaintService())->updateStatus(
            $id,
            (string) $this->request->getPost('status'),
            $this->request->getPost('assigned_to') ? (int) $this->request->getPost('assigned_to') : null,
            $this->request->getPost('priority') ?: null
        );

        return redirect()->to(site_url('cs/komplain/' . $id))->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function mergeComplaint(int $id)
    {
        $res = (new ComplaintService())->mergeTickets(
            $id,
            (int) $this->request->getPost('target_complaint_id'),
            (int) session('user_id')
        );

        return redirect()->back()->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function inbox()
    {
        $data = (new OmnichannelService())->getInboxPageData($this->request->getGet());

        return view('shared/omnichannel', array_merge($data, [
            'title'     => 'Omnichannel Inbox - CS / Sales',
            'pageTitle' => 'Integrasi Web & Media Digital (Inbox Terpadu)',
            'baseRoute' => 'cs',
        ]));
    }

    public function inboxSave()
    {
        $res = (new OmnichannelService())->saveInboundOrReply($this->request, (int) session('user_id'));
        return redirect()->to(site_url('cs/inbox'))->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function inboxConvert(int $id)
    {
        $res = (new OmnichannelService())->convertToComplaint($id, (int) session('user_id'), 'cs');
        if (! empty($res['redirect'])) {
            return redirect()->to($res['redirect'])->with($res['ok'] ? 'success' : 'error', $res['message']);
        }
        return redirect()->to(site_url('cs/inbox'))->with($res['ok'] ? 'success' : 'error', $res['message']);
    }
}
