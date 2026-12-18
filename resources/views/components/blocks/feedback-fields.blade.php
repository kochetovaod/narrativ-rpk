@csrf
<input type="hidden" name="submission_id" value="{{ Str::uuid() }}">
<input type="hidden" name="request_type" value="{{ $type }}">
@if (request()->routeIs('catalog.show') && request()->route('product') instanceof \App\Models\Product)
    <input type="hidden" name="product_id" value="{{ request()->route('product')->id }}">
@endif
@if (request()->routeIs('services.show') && request()->route('service') instanceof \App\Models\Service)
    <input type="hidden" name="service_id" value="{{ request()->route('service')->id }}">
@endif
<input type="text" name="website" value="" hidden tabindex="-1" autocomplete="off">
<p class="feedback-result" role="status" aria-live="polite"></p>
