@extends('layouts.app')

@section('content')
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">{{ __('Dashboard') }}</div>

                    <div class="card-body">
                        @if (session('status'))
                            <div class="alert alert-success" role="alert">
                                {{ session('status') }}
                            </div>
                        @endif

                        {{ __('You are logged in DEVELOPER VIEW!') }}
                        <br>
                        <button class="btn btn-success mt-2" id="btnImprimir">Mostrar peso</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('btnImprimir').addEventListener('click', function() {
                var myInit = {
                    method: "POST",
                };
                fetch("http://127.0.0.1:62000/bascula.php", myInit)
                    .then((res) => res.json())
                    .then((res) => {
                        console.log(res);
                        alert("El peso es: " + res.peso);
                    })
                    .catch((err) => {
                        console.log(err);
                    });
            });
        });
    </script>
@endsection
