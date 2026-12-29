@extends('layouts.app')

@section('header')
    @include('header')
@endsection

@section('nav')
    @include('nav')
@endsection

@section('content')
<script>
    document.addEventListener('keydown', function(e) {
        if (e.key === 'PrintScreen') {
            navigator.clipboard.writeText('Screenshots are disabled.');
        }
    });

</script>
    @include('main_layouts.main', ['imrads' => $imrads])
@endsection

@section('footer')
    @include('footer')
@endsection
