@php
    $emcaSwalText = [
        'ok' => __('OK'),
        'confirm' => __('Yes, continue'),
        'cancel' => __('Cancel'),
        'confirmTitle' => __('Please confirm'),
        'close' => __('Close'),
    ];
@endphp
<script>
    window.emcaSwalText = @json($emcaSwalText);
</script>
