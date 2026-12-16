@props(['value'])
<input type="text" name="drank_at" inputmode="numeric" autocomplete="off" maxlength="5"
       pattern="([01][0-9]|2[0-3]):[0-5][0-9]" placeholder="HH:mm" value="{{ $value }}" required>
