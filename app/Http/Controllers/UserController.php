<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            if (auth()->check() && auth()->user()->user_type !== 1) {
                return redirect('dashboard');
            }
            return $next($request);
        });
    }

    public function index()
    {
        $totalData = User::whereIn('user_type', [
            User::TYPE_STAFF,
            User::TYPE_CUTTER,
            User::TYPE_STITCHER,
            User::TYPE_CHECKER,
            User::TYPE_ALL_WORKER,
        ])->latest()->get();

        return view('admin.users.index', compact('totalData'));
    }

    public function create()
    {
        $roles = User::roleOptions();
        return view('admin.users.create', compact('roles'));
    }

    public function store(Request $request)
    {
        $this->validate($request, [
            'name' => 'required',
            'email' => 'nullable|email|unique:users,email',
            'phone' => 'nullable|string|max:30|unique:users,phone',
            'password' => 'required',
            'user_type' => ['required', Rule::in(array_keys(User::roleOptions()))],
        ]);

        if (!$request->filled('email') && !$request->filled('phone')) {
            return back()->withInput()->withErrors(['email' => 'Email or phone is required.']);
        }

        User::create([
            'name' => $request->name,
            'email' => $request->filled('email') ? $request->email : null,
            'phone' => $request->filled('phone') ? $request->phone : null,
            'password' => $request->password,
            'user_type' => (int) $request->user_type,
        ]);

        return redirect()->route('user.index')->with('success', 'User created.');
    }

    public function show($id)
    {
        //
    }

    public function edit($id)
    {
        $edit = User::findOrFail($id);
        $roles = User::roleOptions();
        return view('admin.users.update', compact('edit', 'roles'));
    }

    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $this->validate($request, [
            'name' => 'required',
            'email' => 'nullable|email|unique:users,email,' . $id,
            'phone' => 'nullable|string|max:30|unique:users,phone,' . $id,
            'user_type' => ['required', Rule::in(array_keys(User::roleOptions()))],
        ]);

        if (!$request->filled('email') && !$request->filled('phone')) {
            return back()->withInput()->withErrors(['email' => 'Email or phone is required.']);
        }

        $data = [
            'name' => $request->name,
            'email' => $request->filled('email') ? $request->email : null,
            'phone' => $request->filled('phone') ? $request->phone : null,
            'user_type' => (int) $request->user_type,
        ];
        if ($request->filled('password')) {
            $data['password'] = $request->password;
        }

        $user->update($data);
        return redirect()->route('user.index')->with('success', 'User updated.');
    }

    public function destroy($id)
    {
        User::findOrFail($id)->delete();
        return redirect()->route('user.index')->with('success', 'User deleted.');
    }
}
