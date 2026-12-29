@extends('layouts.super_admin')

@section('content')
    <div class="page-inner">
        <div class="card max-w-2xl mx-auto">
            <div class="card-header">
                <div class="card-title">Fix imported admin</div>
            </div>
            <div class="card-body">
                @if ($invalidadmin->error_message)
                    <div class="alert alert-danger">{{ $invalidadmin->error_message }}</div>
                @endif
                @foreach ($errors->all() as $error)
                    <div class="alert alert-danger">{{ $error }}</div>
                @endforeach

                <form method="POST" action="{{ route('super_admin.invalidadmin.update', $invalidadmin) }}">
                    @csrf
                    @method('PUT')

                    @foreach (['user_code' => ['Admin code', 'text'], 'name' => ['Name', 'text'], 'email' => ['Email', 'email'], 'phone' => ['Phone (09XXXXXXXXX)', 'text']] as $field => [$label, $type])
                        <div class="mb-3">
                            <label for="{{ $field }}" class="form-label">{{ $label }}</label>
                            <input id="{{ $field }}" name="{{ $field }}" type="{{ $type }}" class="form-control"
                                value="{{ old($field, $invalidadmin->$field) }}" @required($field !== 'phone')>
                        </div>
                    @endforeach

                    <div class="mb-3">
                        <label for="bday" class="form-label">Birthday</label>
                        <input id="bday" name="bday" type="date" class="form-control"
                            value="{{ old('bday', $invalidadmin->birthday) }}" required>
                    </div>

                    <input type="hidden" name="type" value="{{ $invalidadmin->type ?: 'admin' }}">

                    <div class="mb-3">
                        <label for="status" class="form-label">Status</label>
                        <select id="status" name="status" class="form-select">
                            <option value="Active">Active</option>
                            <option value="Deactive" @selected(old('status', $invalidadmin->status) === 'Deactive')>Deactive</option>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-primary">Save admin</button>
                    <a href="{{ route('super_admin.admin') }}" class="btn btn-secondary">Cancel</a>
                </form>
            </div>
        </div>
    </div>
@endsection
