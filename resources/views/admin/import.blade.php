<section data-admin-page="import" data-title="Import Records" data-description="Add drivers or tricycles from a prepared CSV file." hidden>
    <x-admin.panel title="Upload a CSV File">
        <form id="import-form" method="post" action="{{ route('admin.imports.store') }}" enctype="multipart/form-data" class="ts-form-stack mt-0">@csrf
            <div class="ts-import-top">
                <div class="ts-note">
                    <h3>Step 1 — Choose a record type</h3>
                    <p>Only driver and tricycle records can be imported.</p>
                </div>
                <x-admin.field label="Import Type" name="record_type" type="select">
                    <option value="drivers">Drivers</option>
                    <option value="tricycles">Tricycles</option>
                </x-admin.field>
            </div>
            <label class="ts-dropzone" for="csv_file" id="csv-dropzone">
                <strong>Choose a UTF-8 CSV file</strong>
                <span>Click to select or drop a prepared file · Up to 1 MB / 1,000 records</span>
                <input class="form-control" id="csv_file" name="csv_file" type="file" accept=".csv,text/csv" required>
            </label>
            <div class="ts-muted">
                <div>Drivers: name, username, email, contact, type.</div>
                <div>Tricycles: unit, plate, model, rate, status.</div>
            </div>
            <div>
                <a href="#" id="csv-template-download" class="ts-text-button">Download sample CSV template</a>
            </div>
            <p id="csv-preview" role="status" class="ts-muted mb-0">No file selected. Choose a CSV to preview its records.</p>
        </form>
    </x-admin.panel>
    <x-admin.panel title="Preview and Validate">
        <p class="ts-muted">Step 2 — Check records before importing.</p>
        <div class="table-responsive" tabindex="0" role="region" aria-label="CSV validation preview">
            <table class="table ts-table">
                <caption class="visually-hidden">CSV import preview and validation</caption>
                <thead>
                    <tr>
                        <th scope="col">CSV Row</th>
                        <th scope="col">Record</th>
                        <th scope="col">Validation</th>
                        <th scope="col">Reason</th>
                    </tr>
                </thead>
                <tbody id="csv-preview-body">
                    <tr><td colspan="4" class="text-center ts-muted">No records to preview yet.</td></tr>
                </tbody>
            </table>
        </div>
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <p class="ts-muted mb-0">Invalid or duplicate rows will be excluded from the import.</p>
            <button id="csv-confirm-btn" class="btn btn-primary" type="submit" form="import-form" disabled>Confirm Valid Rows</button>
        </div>
    </x-admin.panel>
</section>
