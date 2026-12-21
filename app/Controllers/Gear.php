<?php

namespace App\Controllers;

class Gear extends Site
{
    public const TYPES = ['stock_in','stock_out','company_hold','company_release','damaged','repaired'];
    public function listing()
    {
        $q = \App\Libraries\Reports::query('inventory_report');
        foreach (['category' => 'category','status' => 'equipment_status'] as $key => $column) {
            if ($value = queryValue($key)) {
                $q->where($column, $value);
            }
        }
        if (($search = queryValue('q')) !== '') {
            $q->groupStart()->like('equipment_name', $search)->orLike('item_code', $search)->groupEnd();
        }
        return $this->page('Equipment', 'management/equipment', resultPage(tableOrder($q,array_combine($keys=['item_code','equipment_name','category','daily_rate','available_stock','equipment_status'],$keys),'equipment_name')->orderBy('id'),25));
    }
    public function form($id = null)
    {
        $item = $id ? $this->record('equipment_items', $id) : [];
        $history = $id ? \App\Libraries\Reports::query('stock_adjustment_report')->where('item_code', $item['item_code'])->orderBy('id', 'DESC')->limit(25)->get()->getResultArray() : [];
        return $this->page($id ? $item['name'] : 'Add equipment', 'management/edit_equipment', compact('item', 'history'));
    }
    public function save($id = null)
    {
        $url = '/management/equipment/'.($id ?? 'new');
        if ($id) $this->record('equipment_items', $id);
        $rules = ['name' => 'required|min_length[2]|max_length[150]','description' => 'permit_empty|max_length[4000]','category' => 'required|in_list['.implode(',', Shop::CATEGORIES).']','daily_rate' => 'required|regex_match[/^[0-9]{1,8}(\.[0-9]{1,2})?$/]|greater_than[0]'];
        if (!$id) {
            $rules['total_stock'] = 'required|is_natural|less_than[1000000000]';
        }
        $photo = $this->request->getFile('photo');
        $upload = $photo && $photo->getError() !== UPLOAD_ERR_NO_FILE;
        if ($upload) {
            $rules['photo'] = [
                'rules' => 'uploaded[photo]|is_image[photo]|mime_in[photo,image/jpeg,image/png,image/webp]|ext_in[photo,jpg,jpeg,png,webp]|max_size[photo,4096]|max_dims[photo,6000,6000]',
                'errors' => [
                    'mime_in' => 'Choose a JPEG, PNG or WebP with a matching file extension.',
                    'ext_in' => 'Use the matching file extension .jpg, .jpeg, .png or .webp.',
                    'is_image' => 'Choose a valid JPEG, PNG or WebP photograph.',
                    'max_size' => 'Choose a photograph up to 4 MiB.',
                    'max_dims' => 'Choose a photograph up to 6000 × 6000 pixels.',
                ],
            ];
        }
        if (!$this->validateData($this->request->getPost(), $rules)) {
            return $this->invalid($url);
        }
        $row = $this->request->getPost(['name','description','category','daily_rate']);
        if (mb_strlen(trim($this->request->getPost('name'))) < 2) {
            return $this->fieldError($url, 'name', 'Enter a name of at least two characters.');
        }
        $row['name'] = trim($row['name']);
        $row['is_active'] = $this->request->getPost('active') === '1' ? 1 : 0;
        $old = [];
        if (!$id) {
            $row['item_code'] = 'PGR-'.strtoupper(bin2hex(random_bytes(5)));
            $row['total_stock'] = $this->request->getPost('total_stock');
        }
        if ($upload) {
            $ext = ['image/jpeg' => 'jpg','image/png' => 'png','image/webp' => 'webp'][$photo->getMimeType()];
            $file = bin2hex(random_bytes(16)).'.'.$ext;
            try {
                if (!$photo->move(FCPATH.'uploads/equipment', $file)) {
                    return $this->done($url, 'Could not save the photograph. Check upload permissions.');
                }
            } catch (\Throwable $e) {
                return $this->done($url, 'Could not save the photograph. Check upload permissions.');
            }
            $row['image'] = 'uploads/equipment/'.$file;
        }
        $db = db_connect();
        $q = $db->table('equipment_items');
        try {
            if (!$db->transException(true)->transBegin()) {
                throw new \RuntimeException('Could not begin equipment transaction.');
            }
            if ($id) {
                $old = $db->query('SELECT image FROM equipment_items WHERE id=? FOR UPDATE', [$id])->getRowArray();
                if (!$old) throw new \RuntimeException();
            }
            $ok = $id ? $q->where('id', $id)->update($row) : $q->insert($row);
            if (!$ok || !$db->transStatus() || !$db->transCommit()) {
                throw new \RuntimeException();
            }
        } catch (\Throwable $e) {
            $db->transRollback();
            if ($upload) $this->cleanup($row['image']);
            return $this->done($url, 'Could not save equipment. Check the details.');
        }
        if ($upload) {
            $this->cleanup($old['image'] ?? null);
        }
        return $this->done('/management/equipment', 'Equipment saved.');
    }
    private function cleanup($path)
    {
        if ($path && preg_match('~^uploads/equipment/[a-f0-9]{32}\.(jpg|png|webp)$~D', $path) && !db_connect()->table('equipment_items')->where('image', $path)->countAllResults() && is_file(FCPATH.$path)) {
            unlink(FCPATH.$path);
        }
    }
    public function remove($id)
    {
        $db = db_connect();
        $url = '/management/equipment';
        if (!$db->transException(true)->transBegin()) {
            return $this->done($url, 'Equipment could not be removed.');
        }
        try {
            $item = $db->query('SELECT image FROM equipment_items WHERE id=? FOR UPDATE', [$id])->getRowArray();
            if (!$item) {
                $db->transRollback();
                return $this->done($url, 'This equipment no longer exists.');
            }
            $history = $db->table('rental_items')->where('equipment_id', $id)->countAllResults()
                || $db->table('stock_adjustments')->where('equipment_id', $id)->countAllResults();
            $q = $db->table('equipment_items')->where('id', $id);
            $ok = $history ? $q->update(['is_active'=>0]) : $q->delete();
            if (!$ok || !$db->transStatus() || !$db->transCommit()) throw new \RuntimeException();
        } catch (\Throwable $e) {
            $db->transRollback();
            return $this->done($url, 'Equipment could not be removed. Refresh and check its history.');
        }
        if ($history) return $this->done($url, 'Historical records retained. Equipment deactivated.');
        $this->cleanup($item['image']);
        return $this->done('/management/equipment', 'Equipment removed.');
    }
    public function adjust($id)
    {
        $url = '/management/equipment/'.$id;
        if (!$this->validateData($this->request->getPost(), ['type' => 'required|in_list['.implode(',', self::TYPES).']','quantity' => 'required|is_natural_no_zero|less_than[1000000000]','reason' => 'required|max_length[1000]'])) {
            return $this->invalid($url);
        }
        return $this->changeRental('adjust', [$id,session('uid'),$this->request->getPost('type'),$this->request->getPost('quantity'),$this->request->getPost('reason')], $url, 'Stock adjusted.');
    }
}
