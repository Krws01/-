<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Rules\MaxBcryptPasswordBytes;
use App\Support\Phone;
use App\Support\PlateNormalizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        return view('profile.edit', [
            'user'   => $request->user()->load('experiences'),
            'skills' => User::SKILLS,
        ]);
    }

    public function update(Request $request)
    {
        $user = $request->user();

        $request->merge([
            'emergency_phone' => Phone::normalize($request->input('emergency_phone')),
            'national_id'     => preg_replace('/\D+/', '', PlateNormalizer::latinDigits((string) $request->input('national_id'))),
        ]);

        $maxBirth = now()->subYears((int) config('ops.min_age'))->toDateString();

        $data = $request->validate([
            'name'             => ['required', 'string', 'max:100'],
            'national_id'      => ['required', 'regex:/^[12]\d{9}$/'],
            'birth_date'       => ['required', 'date', 'before_or_equal:' . $maxBirth],
            'city'             => ['required', 'string', 'max:60'],
            'emergency_name'   => ['required', 'string', 'max:100'],
            'emergency_phone'  => ['required', 'regex:/^\d{7,15}$/'],
            'experience_years' => ['required', 'integer', 'min:0', 'max:50'],
            'skills'           => ['nullable', 'array'],
            'skills.*'         => [Rule::in(array_keys(User::SKILLS))],
            'bio'              => ['nullable', 'string', 'max:600'],
            'experiences'      => ['nullable', 'array', 'max:30'],
            'experiences.*.exhibition_name' => ['nullable', 'string', 'max:150'],
            'experiences.*.year'            => ['nullable', 'integer', 'between:1990,' . (now()->year + 1)],
            'experiences.*.role'            => ['nullable', 'string', 'max:100'],
            'experiences.*.company'         => ['nullable', 'string', 'max:150'],
            'password'         => ['nullable', 'string', 'min:12', new MaxBcryptPasswordBytes, 'confirmed'],
        ], [
            'name.required'             => 'الاسم الكامل مطلوب.',
            'national_id.required'      => 'رقم الهوية / الإقامة مطلوب.',
            'national_id.regex'         => 'رقم الهوية / الإقامة يجب أن يكون 10 أرقام ويبدأ بـ 1 أو 2.',
            'birth_date.required'       => 'تاريخ الميلاد مطلوب.',
            'birth_date.before_or_equal'=> 'العمر يجب ألا يقل عن ' . config('ops.min_age') . ' سنة.',
            'city.required'             => 'المدينة مطلوبة.',
            'emergency_name.required'   => 'اسم جهة الاتصال للطوارئ مطلوب.',
            'emergency_phone.required'  => 'جوال الطوارئ مطلوب.',
            'emergency_phone.regex'     => 'جوال الطوارئ غير صحيح.',
            'experience_years.required' => 'سنوات الخبرة مطلوبة (اكتب 0 إن لم تكن لديك).',
            'experiences.*.year.between'=> 'سنة المعرض غير صحيحة.',
            'password.min'              => 'كلمة المرور الجديدة 12 خانة على الأقل.',
            'password.confirmed'        => 'تأكيد كلمة المرور غير مطابق.',
        ]);

        $firstTime = !$user->isProfileComplete();

        DB::transaction(function () use ($user, $data, $firstTime) {
            $experiences = collect($data['experiences'] ?? [])
                ->filter(fn ($e) => !empty(trim((string) ($e['exhibition_name'] ?? ''))))
                ->map(fn ($e) => [
                    'exhibition_name' => trim($e['exhibition_name']),
                    'year'            => $e['year'] ?? null,
                    'role'            => $e['role'] ?? null,
                    'company'         => $e['company'] ?? null,
                ])->values();

            $payload = collect($data)->except(['experiences', 'password'])->all();
            $payload['skills'] = array_values($data['skills'] ?? []);
            if (!empty($data['password'])) {
                $payload['password'] = $data['password'];
            }
            if ($firstTime) {
                $payload['profile_completed_at'] = now();
            }

            $user->update($payload);

            $user->experiences()->delete();
            $user->experiences()->createMany($experiences->all());
        });

        return $firstTime
            ? redirect()->route('home')->with('status', 'تم حفظ بياناتك. يمكنك الآن استخدام التطبيق.')
            : back()->with('status', 'تم تحديث بياناتك.');
    }
}
