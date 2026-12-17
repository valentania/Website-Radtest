#!/usr/bin/perl
# Membuat config/engine.php membaca daftar host dari ENGINE_ALLOWED_HOSTS di .env.
#
#   perl tools/patch_allowed_hosts.pl            -> hanya menampilkan rencana
#   perl tools/patch_allowed_hosts.pl --apply    -> menerapkan (cadangan: config/engine.php.bak)
#
use strict;
use warnings;
use File::Copy;

my $apply = grep { $_ eq '--apply' } @ARGV;
my $cfg   = 'config/engine.php';
my $envx  = '.env.example';

open(my $in, '<', $cfg) or die "Tidak bisa membuka $cfg: $!\n";
local $/; my $src = <$in>; close $in;

my $new = q{'allowed_hosts' => array_values(array_unique(array_filter(array_map('strtolower', array_map('trim', explode(',', (string) env('ENGINE_ALLOWED_HOSTS', '127.0.0.1,localhost'))))))),};

if ($src =~ /ENGINE_ALLOWED_HOSTS/) {
    print "config/engine.php sudah membaca ENGINE_ALLOWED_HOSTS. Tidak ada yang diubah.\n";
} elsif ($src =~ /^([ \t]*)'allowed_hosts'\s*=>\s*\[[^\]]*\]\s*,/m) {
    my $indent = $1;
    my $old = $&;
    print "SEBELUM : $old\n";
    print "SESUDAH : $indent$new\n";
    if ($apply) {
        copy($cfg, "$cfg.bak") or die "Backup gagal: $!\n";
        $src =~ s/^[ \t]*'allowed_hosts'\s*=>\s*\[[^\]]*\]\s*,/$indent$new/m;
        open(my $o, '>', $cfg) or die $!; print $o $src; close $o;
        print "Diterapkan. Cadangan: $cfg.bak\n";
    }
} else {
    die "Baris 'allowed_hosts' => [...] tidak ditemukan di $cfg. Ubah manual.\n";
}

if (-f $envx) {
    open(my $e, '<', $envx) or die $!; my $t = <$e>; close $e;
    if ($t =~ /ENGINE_ALLOWED_HOSTS/) {
        print ".env.example sudah memuat ENGINE_ALLOWED_HOSTS.\n";
    } else {
        print "Akan menambahkan ENGINE_ALLOWED_HOSTS ke $envx\n";
        if ($apply) {
            open(my $a, '>>', $envx) or die $!;
            print $a "\n# Host yang boleh diuji, dipisah koma, tanpa http:// dan tanpa path. Hanya host milik sendiri atau yang sudah memberi izin tertulis.\nENGINE_ALLOWED_HOSTS=127.0.0.1,localhost\n";
            close $a;
        }
    }
} else {
    print "(.env.example tidak ditemukan, lewati)\n";
}
print $apply ? "Selesai.\n" : "Ini baru rencana. Tambahkan --apply untuk menerapkan.\n";
