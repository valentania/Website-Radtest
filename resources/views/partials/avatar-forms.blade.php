<form id="avatar-form" method="POST" action="{{ route('settings.avatar') }}" enctype="multipart/form-data" style="display:none;">@csrf</form>
<form id="avatar-delete-form" data-confirm="Foto profil akan dihapus permanen." data-confirm-title="Hapus foto?" data-confirm-ok="Hapus" method="POST" action="{{ route('settings.avatar.delete') }}" style="display:none;">@csrf @method('DELETE')</form>
