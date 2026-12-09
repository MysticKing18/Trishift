<section data-admin-page="import" data-title="Import Records" data-description="Add drivers or tricycles from a prepared CSV file." hidden>
    <x-admin.panel title="Import CSV Records"><p class="ts-muted">Imports are validated on the server and saved atomically. Invalid files are rejected without partial imports.</p><form method="post" action="{{ route('admin.imports.store') }}" enctype="multipart/form-data" class="ts-form-stack">@csrf
        <x-admin.field label="Record Type" name="record_type" type="select"><option value="drivers">Drivers</option><option value="tricycles">Tricycles</option></x-admin.field>
        <div class="ts-field"><label for="csv_file">CSV file (max 1 MB; max 1,000 records)</label><input class="form-control" id="csv_file" name="csv_file" type="file" accept=".csv,text/csv" required></div>
        <p class="ts-muted">Drivers require columns: name, contact, type. Tricycles require: unit, plate, model, rate, status.</p><button class="btn btn-primary" type="submit">Validate and Import</button>
    </form></x-admin.panel>
</section>
