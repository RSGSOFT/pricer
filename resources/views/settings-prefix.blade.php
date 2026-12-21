<div class="prefix-row">
    <input type="text" class="p" name="scale_prefixes[{{ $i }}][prefix]" value="{{ $row['prefix'] ?? '' }}" placeholder="22"
           inputmode="numeric" pattern="[0-9]{2}" maxlength="2" autocomplete="off" aria-label="{{ __('ui.scale_prefix') }}">
    <input type="text" class="n" name="scale_prefixes[{{ $i }}][name]" value="{{ $row['name'] ?? '' }}" placeholder="{{ __('ui.name') }}"
           maxlength="100" autocomplete="off" aria-label="{{ __('ui.name') }}">
    <button type="button" class="secondary remove" title="{{ __('ui.remove') }}" aria-label="{{ __('ui.remove') }}">✕</button>
</div>
