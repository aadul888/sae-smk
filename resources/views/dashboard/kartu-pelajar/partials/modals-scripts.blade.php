    @push('scripts')
        <script
            src="{{ asset('js/kartu-pelajar-preview.js') }}?v={{ file_exists(public_path('js/kartu-pelajar-preview.js')) ? filemtime(public_path('js/kartu-pelajar-preview.js')) : time() }}">
        </script>
        <script
            src="{{ asset('js/kartu-pelajar-bulk.js') }}?v={{ file_exists(public_path('js/kartu-pelajar-bulk.js')) ? filemtime(public_path('js/kartu-pelajar-bulk.js')) : time() }}">
        </script>
        <script
            src="{{ asset('js/kartu-pelajar-manage.js') }}?v={{ file_exists(public_path('js/kartu-pelajar-manage.js')) ? filemtime(public_path('js/kartu-pelajar-manage.js')) : time() }}">
        </script>
        <script
            src="{{ asset('js/kartu-pelajar-finance.js') }}?v={{ file_exists(public_path('js/kartu-pelajar-finance.js')) ? filemtime(public_path('js/kartu-pelajar-finance.js')) : time() }}">
        </script>
        <script
            src="{{ asset('js/kartu-pelajar-scan-rfid.js') }}?v={{ file_exists(public_path('js/kartu-pelajar-scan-rfid.js')) ? filemtime(public_path('js/kartu-pelajar-scan-rfid.js')) : time() }}">
        </script>
    @endpush
