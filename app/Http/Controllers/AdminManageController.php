<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AdminManageController extends Controller
{
    public function index(Request $request)
    {
        $q = trim($request->get('q', ''));

        $admins = Admin::query()
            ->when($q !== '', function ($qq) use ($q) {
                $qq->where('name', 'like', "%{$q}%")
                   ->orWhere('email', 'like', "%{$q}%");
            })
            ->orderBy('id')
            ->paginate(10);

        $currentAdminId = session('admin_id');

        return view('admin.admins.index', compact('admins', 'q', 'currentAdminId'));
    }

    public function create()
    {
        return view('admin.admins.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'                  => ['required','string','max:100'],
            'email'                 => ['required','email','max:255', Rule::unique('admins','email')],
            // يعتمد على حقول النموذج (نستخدم password_hash + confirmed)
            'password_hash'         => ['required','string','min:8','confirmed'],
        ]);

        Admin::create([
            'name'          => $data['name'],
            'email'         => $data['email'],
            'password_hash' => Hash::make($data['password_hash']), // إن كان عمودك اسمه password: غيّري المفتاحين
        ]);

        return redirect()->route('admin.admins.index')->with('ok', 'تم إنشاء الأدمن بنجاح ✅');
    }

    public function destroy(Admin $admin)
    {
        $currentId = session('admin_id');

        if ($admin->id == $currentId) {
            return back()->withErrors(['err' => 'لا يمكنك حذف حسابك الحالي.']);
        }

        if (Admin::count() <= 1) {
            return back()->withErrors(['err' => 'لا يمكن حذف آخر أدمن في النظام.']);
        }

        $admin->delete();

        return back()->with('ok', 'تم حذف الأدمن بنجاح.');
    }
}
