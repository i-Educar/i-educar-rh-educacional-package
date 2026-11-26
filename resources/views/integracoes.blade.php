@extends('rh::layout')

@section('titulo', 'Integrações educacionais')
@section('migalha', 'Integrações')
@section('titulo-tela', 'Integrações educacionais')
@section('icone-tela', 'fa-sitemap')
@section('lead', 'Como o RH conversa com contratações, quadro, turmas, eventos e i-Diário.')

@section('conteudo')
<section class="bloco">
    <h2><i class="fa fa-sitemap"></i> Mapa</h2>
    <div style="overflow-x:auto">
        <table>
            <thead>
                <tr>
                    <th>Módulo</th>
                    <th>Papel no RH</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach($mapa as $m)
                    <tr>
                        <td><strong>{{ $m['modulo'] }}</strong></td>
                        <td>{{ $m['papel'] }}</td>
                        <td>
                            @if(in_array($m['status'], ['preservado', 'ligado', 'submenu RH', 'domínio', 'canônico no RH', 'admin'], true))
                                <span class="badge ok">{{ $m['status'] }}</span>
                            @else
                                <span class="badge warn">{{ $m['status'] }}</span>
                            @endif
                        </td>
                        <td>
                            @if(($m['url'] ?? '#') !== '#')
                                <a class="botao claro" href="{{ url($m['url']) }}">Abrir</a>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>
@endsection
