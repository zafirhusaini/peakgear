<?php
namespace App\Controllers;

use App\Models\UserModel;

class Hiker extends Site
{
    public function dashboard()
    {
        $base = db_connect()->table('rentals')->where('user_id', session('uid'));
        $upcoming = (clone $base)->where('status','confirmed')->where('return_due_date >=',date('Y-m-d'))
            ->orderBy('pickup_date')->limit(4)->get()->getResultArray();
        $active = (clone $base)->where('status','picked_up')->orderBy('return_due_date')->limit(4)->get()->getResultArray();
        $recent = $base->orderBy('id','DESC')->limit(4)->get()->getResultArray();
        return $this->page('My dashboard','customer/dashboard',compact('active','upcoming','recent'));
    }

    public function profile()
    {
        $user = $this->record('users',session('uid'));
        return $this->page('My profile','customer/profile', [
            'values'=>['fullname'=>$user['name'],'email'=>$user['email'],'phone'=>$user['phone'],'emergency'=>$user['emergency_contact']],
        ]);
    }

    public function save()
    {
        $fields = $this->request->getPost(['fullname','email','phone','emergency']);
        if (!$this->validateData($fields, Account::PROFILE_RULES)) {
            return $this->invalid('/profile');
        }
        $existing = $this->record('users', session('uid'));
        foreach (['phone'=>'phone', 'emergency'=>'emergency_contact'] as $field=>$column) {
            $normalized = Account::malaysiaPhone($fields[$field]);
            if ($normalized === null && $fields[$field] !== $existing[$column]) {
                return $this->fieldError('/profile', $field, 'Enter a valid Malaysian phone number, e.g. +60 12 345 6789.');
            }
            $fields[$field] = $normalized ?? $existing[$column];
        }
        $email = strtolower(trim($fields['email']));
        if (str_ends_with($email,'@adminpeakgear.com') || mb_strlen(trim($fields['fullname'])) < 2) {
            return $this->fieldError('/profile', mb_strlen(trim($fields['fullname'])) < 2 ? 'fullname' : 'email', 'Check the name and email domain.');
        }
        $name = trim($fields['fullname']);
        try {
            $ok = model(UserModel::class)->update(session('uid'),[
                'email'=>$email,'name'=>$name,'phone'=>$fields['phone'],'emergency_contact'=>$fields['emergency'],
            ]);
        } catch (\Throwable $error) {
            $ok = false;
        }
        if (!$ok) {
            return $this->fieldError('/profile','email','Unable to save. Check that the email is available.');
        }
        session()->set('name',$name);
        return $this->done('/profile','Profile updated.');
    }

    public function password()
    {
        return $this->page('Change password','customer/profile');
    }

    public function changePassword()
    {
        $admin = session('role') === 'admin';
        $url = $admin ? '/management/password' : '/password';
        $key = 'password_'.session('uid');
        if (!service('throttler')->check($key, 6, 60)) {
            return $this->done($url,'Please wait a minute before trying again.');
        }
        $p = $this->request->getPost(['current','password','confirm']);
        if (!$this->validateData($p, ['current'=>'required|string'] + Account::PASSWORD_RULES)) {
            return $this->invalid($url);
        }
        $user = $this->record('users',session('uid'));
        if (strlen($p['current']) > 72 || !password_verify($p['current'],$user['password'])) {
            return $this->done($url,'Current password is incorrect.');
        }
        if (strlen($p['password'])>72 || str_contains($p['password'],"\0") || $p['current']===$p['password']) {
            return $this->done($url,'Choose a different password of at most 72 bytes without null characters.');
        }
        $hash = password_hash($p['password'], PASSWORD_DEFAULT);
        $db = db_connect();
        $db->table('users')->where(['id'=>$user['id'],'password'=>$user['password']])->update(['password'=>$hash]);
        if ($db->affectedRows()!==1) {
            return $this->done($url,'Unable to change password. Sign in and try again.');
        }
        session()->regenerate(true);
        session()->set('authVersion',hash('sha256',$hash));
        return $this->done($admin ? '/management' : '/profile','Password changed. Other sessions must sign in again.');
    }
}
