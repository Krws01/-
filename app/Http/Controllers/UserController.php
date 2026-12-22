<?php

namespace App\Http\Controllers;

use App\Rules\MaxBcryptPasswordBytes;
use App\Models\User;
use App\Support\Phone;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index()
    {
        return view('users.index', ['users' => User::orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $request->merge(['phone' => Phone::normalize($request->input('phone'))]);

        $data = $request->validate([
            'name'     => ['required', 'string', 'max:100'],
            'phone'    => ['required', 'regex:/^\d{7,15}$/', 'unique:users,phone'],
            'role'     => ['required', Rule::in(array_keys(User::ROLES))],
            'password' => ['required', 'string', 'min:12', new MaxBcryptPasswordBytes],
        ], $this->messages());

        User::create($data + ['is_active' => true]);

        return back()->with('status', 'تمت إضافة المستخدم.');
    }

    public function update(Request $request, User $user)
    {
        $request->merge(['phone' => Phone::normalize($request->input('phone'))]);

        $data = $request->validate([
            'name'      => ['required', 'string', 'max:100'],
            'phone'     => ['required', 'regex:/^\d{7,15}$/', Rule::unique('users', 'phone')->ignore($user->id)],
            'role'      => ['required', Rule::in(array_keys(User::ROLES))],
            'password'  => ['nullable', 'string', 'min:12', new MaxBcryptPasswordBytes],
        ], $this->messages());

        // لا يعطّل الأدمن نفسه أو يُنزل دوره بالخطأ
        $isSelf = $user->id === $request->user()->id;
        $data['is_active'] = $isSelf ? true : $request->boolean('is_active');
        if ($isSelf) {
            $data['role'] = $user->role;
        }
        if (empty($data['password'])) {
            unset($data['password']);
        }

        $user->update($data);

        return back()->with('status', 'تم حفظ المستخدم ' . $user->name);
    }

    private function messages(): array
    {
        return [
            'name.required'     => 'الاسم مطلوب.',
            'phone.required'    => 'رقم الجوال مطلوب.',
            'phone.regex'       => 'رقم الجوال غير صحيح.',
            'phone.unique'      => 'رقم الجوال مستخدم لمستخدم آخر.',
            'password.required' => 'كلمة المرور مطلوبة.',
            'password.min'      => 'كلمة المرور الجديدة 12 خانة على الأقل.',
        ];
    }
}
