@php
    $faviconUrl = null;
    $faviconType = 'image/x-icon';

    try {
        $themeFavicon = class_exists(\Botble\Theme\Facades\Theme::class) ? \Botble\Theme\Facades\Theme::getFavicon() : null;

        if ($themeFavicon) {
            $faviconUrl = \Botble\Media\Facades\RvMedia::getImageUrl($themeFavicon);
            $faviconType = rescue(fn () => \Botble\Media\Facades\RvMedia::getMimeType($themeFavicon), 'image/x-icon', false);
        }
    } catch (\Throwable) {
        $faviconUrl = null;
    }

    if (! $faviconUrl) {
        $faviconUrl = app('Botble\Base\Helpers\AdminHelper')->getAdminFaviconUrl();
        $faviconType = setting('admin_favicon_type', 'image/x-icon');
    }
@endphp

@if ($faviconUrl)
    <link rel="shortcut icon" href="{{ $faviconUrl }}" type="{{ $faviconType }}">
    <link rel="icon" href="{{ $faviconUrl }}" type="{{ $faviconType }}">
@endif
