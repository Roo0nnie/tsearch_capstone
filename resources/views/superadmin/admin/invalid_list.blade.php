@if ($invalidadmins->isNotEmpty())
    <div class="page-inner">
        <div class="card">
            <div class="card-header">
                <div class="card-title">Rows that failed to import ({{ $invalidadmins->count() }})</div>
            </div>
            <div class="card-body table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Code</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Problem</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($invalidadmins as $row)
                            <tr>
                                <td>{{ $row->user_code }}</td>
                                <td>{{ $row->name }}</td>
                                <td>{{ $row->email }}</td>
                                <td>{{ $row->error_message }}</td>
                                <td class="flex gap-2">
                                    <a href="{{ route('super_admin.invalidadmin.edit', $row) }}" class="btn btn-primary btn-sm">Fix</a>
                                    <form method="POST" action="{{ route('super_admin.invalidadmin.delete', $row) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm">Discard</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endif
