<div class="checkbox-custom checkbox-primary mb-3">
    <input type="hidden" name="mute_defeat_announcement" value="0">
    <input type="checkbox" id="mute-defeat-announcement" name="mute_defeat_announcement" value="1"
           @checked(old('mute_defeat_announcement', $monster->mute_defeat_announcement ?? false))>
    <label for="mute-defeat-announcement">Не объявлять в чате о победе над боссом</label>
</div>
