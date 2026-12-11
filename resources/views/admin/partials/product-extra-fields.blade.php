{{-- Shared by Add Product and Edit Product: dietary tags, allergy info and cart suggestions. --}}
@php
    $selectedTags = array_map('intval', old('dietary_tags', $selectedTagIds ?? []));
@endphp
<div class="col-12">
    <label class="form-label d-block">Verified Dietary Tags</label>
    @forelse($dietaryTags as $tag)
        <div class="form-check form-check-inline">
            <input class="form-check-input" type="checkbox" name="dietary_tags[]" id="tag{{ $tag->tag_id }}" value="{{ $tag->tag_id }}" @checked(in_array($tag->tag_id, $selectedTags, true))>
            <label class="form-check-label" for="tag{{ $tag->tag_id }}">{{ $tag->tag_name }}</label>
        </div>
    @empty
        <p class="text-muted small mb-0">No tags yet. <a href="{{ route('admin.dietary-tags.index') }}">Create dietary tags</a>.</p>
    @endforelse
    <small class="text-muted d-block">Only tick a tag after checking the recipe and ingredients. Customers rely on these tags.</small>
</div>

<div class="col-12">
    <label class="form-label" for="allergen_info">Allergy & Cross Contact Information</label>
    <textarea id="allergen_info" name="allergen_info" class="form-control" rows="2" maxlength="1000" placeholder="e.g. Contains milk and wheat. May contain traces of nuts.">{{ old('allergen_info', $product->allergen_info ?? '') }}</textarea>
</div>

<div class="col-12">
    <div class="form-check">
        <input type="hidden" name="pairs_well" value="0">
        <input class="form-check-input" type="checkbox" name="pairs_well" id="pairs_well" value="1" @checked(old('pairs_well', $product->pairs_well ?? false))>
        <label class="form-check-label" for="pairs_well">Suggest in the cart as "Pairs Well With" (e.g. candles, chocolates, greeting cards)</label>
    </div>
</div>
