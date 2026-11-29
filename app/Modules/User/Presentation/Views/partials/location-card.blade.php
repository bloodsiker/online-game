@if($location)
    <div style="position:relative;width:100%;overflow:hidden;background:linear-gradient(135deg,#d9b98b,#8d704d);border:1px solid #b68b62;box-sizing:border-box;">
        <div aria-hidden="true" style="padding-top:40%;"></div>
        @if($location->map?->profile_image)
            <img src="{{ $location->map->profile_image }}" alt="{{ $location->map->name }}" style="position:absolute;top:0;left:0;display:block;width:100%;height:100%;object-fit:cover;object-position:center;">
        @endif
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cinzel+Decorative:wght@700&display=swap">
        <span title="Номер локации" style="position:absolute;top:6px;right:10px;font:700 22px/1 'Cinzel Decorative',Cambria,Georgia,serif;letter-spacing:2px;color:rgba(255,236,176,.85);text-shadow:0 0 4px rgba(255,214,120,.9),0 0 10px rgba(255,190,70,.75),0 0 18px rgba(255,160,40,.45),0 1px 3px rgba(0,0,0,.9);pointer-events:none;">{{ $location->id }}</span>
        <div style="position:absolute;bottom:0;left:0;right:0;padding:18px 8px 8px;background:linear-gradient(transparent,rgba(0,0,0,.75));text-align:center;">
            <b style="color:#fff0c4;text-shadow:0 1px 2px #000;">{{ $location->map?->name }}</b>
        </div>
    </div>
@endif
