<div style="text-align:center; margin-bottom:18px;">
    @if (auth()->user()->avatar_path)
        <img src="{{ asset('storage/' . auth()->user()->avatar_path) }}" alt="Foto profil" style="width:84px; height:84px; border-radius:50%; object-fit:cover; display:block; margin:0 auto 12px;">
    @else
        <div style="width:84px; height:84px; border-radius:50%; background:var(--primary-light); color:var(--primary); display:flex; align-items:center; justify-content:center; font-size:32px; font-weight:600; margin:0 auto 12px;">{{ strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</div>
    @endif

    <input type="file" id="av-file" name="avatar" form="avatar-form" accept="image/jpeg,image/png,image/webp" hidden onchange="this.form.submit()">
    <button type="button" class="btn btn-secondary" style="padding:6px 14px; font-size:13px;" onclick="document.getElementById('av-file').click()">Ganti foto</button>
    @if (auth()->user()->avatar_path)
        <button type="submit" form="avatar-delete-form" style="background:none; border:0; color:var(--error); font:inherit; font-size:13px; cursor:pointer; margin-left:8px;">Delete</button>
    @endif
    <div class="hint" style="margin-top:6px;">JPG, PNG, atau WebP, maksimal 2 MB</div>
    @error('avatar') <div class="error">{{ $message }}</div> @enderror
</div>
