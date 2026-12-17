<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

class UsuarioController extends Controller
{
    public function index()
    {
        return view('trabalho.usuarios', ['us' => User::orderByDesc('nivel')->orderBy('name')->paginate(50)]);
    }

    /** Libera um número USP antes do primeiro login. */
    public function gravar(Request $r)
    {
        $d = $r->validate(['codpes' => 'required|integer|min:1|max:2147483647|unique:users,codpes', 'name' => 'required|string|max:150', 'nivel' => 'required|integer|between:1,5']);
        $u = new User;
        // nome e e-mail são atualizados pela Senha Única no primeiro acesso
        $u->forceFill($d + ['email' => 'aguardando'.$d['codpes'].'@senhaunica.invalid'])->save();

        return back()->with('ok', 'Pessoa liberada. O acesso vale a partir do primeiro login com a Senha Única.');
    }

    public function atualizar(Request $r, User $user)
    {
        $d = $r->validate(['nivel' => 'required|integer|between:1,5']);
        $user->forceFill(['nivel' => $d['nivel']])->save();

        return back()->with('ok', "{$user->name}: ".User::NIVEIS[$user->nivel()].'.');
    }
}
