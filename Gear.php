<?php

namespace App\Controllers;

use App\Libraries\DashboardStats;
use App\Libraries\InventoryService;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * Administrator inventory: dashboard, equipment CRUD, stock control.
 * Business logic lives in App\Libraries\InventoryService / DashboardStats.
 */
class Gear extends BaseController
{
    protected InventoryService $inventory;

    /** Set to false only if your route filter already blocks non-admins. */
    protected bool $enforceAdmin = true;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        helper(['form', 'url']);
        $this->inventory = new InventoryService();
    }

    /* ---------------------------- Dashboard ---------------------------- */

    public function dashboard()
    {
        if ($r = $this->guard()) {
            return $r;
        }
        $months = (int) $this->request->getGet('months');
        $months = in_array($months, [3, 6, 12], true) ? $months : 6;
        $stats  = (new DashboardStats($this->inventory))->build($months);

        return view('management/dashboard', $stats + [
            'title'      => 'Dashboard',
            'active'     => 'dashboard',
            'crumbs'     => [['Management', null], ['Dashboard', null]],
            'months'     => $months,
            'stockItems' => $stats['items'],
        ]);
    }

    /* ---------------------------- Equipment ---------------------------- */

    public function index()
    {
        if ($r = $this->guard()) {
            return $r;
        }
        $filters = [
            'q'        => trim((string) $this->request->getGet('q')),
            'status'   => (string) $this->request->getGet('status'),
            'category' => (string) $this->request->getGet('category'),
        ];

        return view('management/equipment', [
            'title'      => 'Equipment',
            'active'     => 'equipment',
            'crumbs'     => [['Management', null], ['Equipment', null]],
            'items'      => $this->inventory->all($filters),
            'filters'    => $filters,
            'categories' => $this->inventory->categories(),
            'stockItems' => $this->inventory->all(),
        ]);
    }

    public function show(int $id)
    {
        if ($r = $this->guard()) {
            return $r;
        }
        $item = $this->findOr404($id);

        return view('management/show_equipment', [
            'title'      => $item['name'],
            'active'     => 'equipment',
            'crumbs'     => [['Management', null], ['Equipment', base_url('management/equipment')], [$item['name'], null]],
            'item'       => $item,
            'history'    => $this->inventory->history($id, '', 15),
            'stockItems' => [$item],
        ]);
    }

    public function create()
    {
        if ($r = $this->guard()) {
            return $r;
        }

        return $this->form(null, 'Add equipment');
    }

    public function store()
    {
        if ($r = $this->guard()) {
            return $r;
        }
        if ($back = $this->validateForm(null)) {
            return $back;
        }
        $id = $this->inventory->create($this->payload(true), $this->request->getFile('image'), $this->adminId());

        return redirect()->to(base_url('management/equipment/' . $id))
            ->with('success', 'Equipment created successfully.');
    }

    public function edit(int $id)
    {
        if ($r = $this->guard()) {
            return $r;
        }

        return $this->form($this->findOr404($id), 'Edit equipment');
    }

    public function update(int $id)
    {
        if ($r = $this->guard()) {
            return $r;
        }
        $this->findOr404($id);
        if ($back = $this->validateForm($id)) {
            return $back;
        }
        $this->inventory->update($id, $this->payload(false), $this->request->getFile('image'));

        return redirect()->to(base_url('management/equipment/' . $id))
            ->with('success', 'Equipment updated.');
    }

    public function delete(int $id)
    {
        if ($r = $this->guard()) {
            return $r;
        }
        [$ok, $msg] = $this->inventory->delete($id);

        return redirect()->to(base_url('management/equipment'))->with($ok ? 'success' : 'error', $msg);
    }

    public function toggle(int $id)
    {
        if ($r = $this->guard()) {
            return $r;
        }
        $state = $this->inventory->toggle($id);
        if ($state === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return redirect()->back()->with('success', $state ? 'Equipment reactivated and visible to customers.' : 'Equipment deactivated and hidden from customers.');
    }

    /* ------------------------------ Stock ------------------------------ */

    public function adjustStock(int $id)
    {
        if ($r = $this->guard()) {
            return $r;
        }
        [$ok, $msg] = $this->inventory->adjust(
            $id,
            (string) $this->request->getPost('action'),
            (int) $this->request->getPost('quantity'),
            (string) $this->request->getPost('reason'),
            $this->adminId()
        );

        return redirect()->back()->with($ok ? 'success' : 'error', $msg);
    }

    public function history()
    {
        if ($r = $this->guard()) {
            return $r;
        }
        $equipmentId = (int) $this->request->getGet('equipment') ?: null;
        $type        = (string) $this->request->getGet('type');

        return view('management/stock_history', [
            'title'      => 'Stock history',
            'active'     => 'equipment',
            'crumbs'     => [['Management', null], ['Equipment', base_url('management/equipment')], ['Stock history', null]],
            'rows'       => $this->inventory->history($equipmentId, $type, 200),
            'equipment'  => $this->inventory->all(),
            'filterId'   => $equipmentId,
            'filterType' => $type,
            'stockItems' => $this->inventory->all(),
        ]);
    }

    /* ----------------------------- Helpers ----------------------------- */

    private function guard(): ?RedirectResponse
    {
        if ($this->enforceAdmin && session()->get('role') !== 'admin') {
            return redirect()->to(base_url('login'))->with('error', 'Administrator access only.');
        }

        return null;
    }

    private function adminId(): int
    {
        return (int) session()->get('user_id');
    }

    private function findOr404(int $id): array
    {
        $item = $this->inventory->find($id);
        if (! $item) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $item;
    }

    private function form(?array $item, string $title)
    {
        return view('management/edit_equipment', [
            'title'      => $title,
            'active'     => 'equipment',
            'crumbs'     => [['Management', null], ['Equipment', base_url('management/equipment')], [$title, null]],
            'item'       => $item,
            'categories' => $this->inventory->categories(),
            'stockItems' => $item ? [$item] : [],
        ]);
    }

    /** Validate the form + image. Returns a redirect when invalid, otherwise null. */
    private function validateForm(?int $id): ?RedirectResponse
    {
        $errors = [];
        if (! $this->validate($this->inventory->rules($id), $this->inventory->messages())) {
            $errors = $this->validator->getErrors();
        }
        if ($msg = $this->inventory->imageError($this->request->getFile('image'))) {
            $errors['image'] = $msg;
        }
        if ($errors) {
            return redirect()->back()->withInput()->with('errors', $errors);
        }

        return null;
    }

    private function payload(bool $withStock): array
    {
        $data = [
            'name'        => trim((string) $this->request->getPost('name')),
            'code'        => strtoupper(trim((string) $this->request->getPost('code'))),
            'category'    => trim((string) $this->request->getPost('category')),
            'description' => trim((string) $this->request->getPost('description')),
            'rate'        => number_format((float) $this->request->getPost('rate'), 2, '.', ''),
            'active'      => $this->request->getPost('active') ? 1 : 0,
        ];
        if ($withStock) {
            $data['total_stock'] = (int) $this->request->getPost('total_stock');
        }

        return $data;
    }
}
