#!/usr/bin/perl
# Mengganti baris abort_unless(... user_id ..., 404) di controller dengan Gate::authorize(...).
#
#   perl tools/apply_policy.pl           -> hanya MENAMPILKAN rencana perubahan (aman)
#   perl tools/apply_policy.pl --apply   -> menerapkan perubahan (cadangan di /tmp/radtest-policy-backup)
#
use strict;
use warnings;
use File::Basename;
use File::Path qw(make_path);
use File::Copy;

my $apply = grep { $_ eq '--apply' } @ARGV;
my ($dir) = grep { $_ ne '--apply' } @ARGV;
$dir //= 'app/Http/Controllers';

# urutan kemunculan di tiap file menentukan ability yang dipakai
my %map = (
    'StressTestController.php'       => ['view'],
    'StressTestRunController.php'    => ['run', 'stop'],
    'StressTestDeleteController.php' => ['delete'],
    'ProgressController.php'         => ['view'],
    'ExportController.php'           => ['export'],
    'PdfExportController.php'        => ['export'],
    'JsonExportController.php'       => ['export'],
    'CloneController.php'            => ['clone'],
    'BaselineController.php'         => ['baseline'],
);

my $own  = qr/(?:auth\(\)->id\(\)|Auth::id\(\)|\$request->user\(\)->id)/;
my $pa   = qr/abort_unless\(\s*(\$\w+)->user_id\s*===\s*$own\s*,\s*404\s*\)\s*;/;
my $pb   = qr/abort_unless\(\s*$own\s*===\s*(\$\w+)->user_id\s*,\s*404\s*\)\s*;/;

die "Folder tidak ditemukan: $dir\n" unless -d $dir;
my $backup = '/tmp/radtest-policy-backup';
make_path($backup) if $apply;

my ($changed, @leftover) = (0);
opendir(my $dh, $dir) or die $!;
for my $f (sort grep { /\.php$/ } readdir $dh) {
    my $path = "$dir/$f";
    open(my $in, '<', $path) or die "$path: $!";
    local $/; my $src = <$in>; close $in;

    my $abilities = $map{$f};
    my $i = 0; my @log;
    my $out = $src;
    my $sub = sub {
        my ($var, $line) = @_;
        my $ab = $abilities ? ($abilities->[$i] // $abilities->[-1]) : 'view';
        $i++;
        push @log, "  baris ~$line: abort_unless(...) -> Gate::authorize('$ab', $var)";
        return "Gate::authorize('$ab', $var);";
    };
    # hitung nomor baris sebelum kecocokan
    $out =~ s{$pa}{ my $l = 1 + (substr($src,0,$-[0]) =~ tr/\n//); $sub->($1, $l) }ge;
    $out =~ s{$pb}{ my $l = 1 + (substr($src,0,$-[0]) =~ tr/\n//); $sub->($1, $l) }ge;

    if ($i == 0) {
        push @leftover, $f if $src =~ /abort_unless\([^;]*user_id/s;
        next;
    }

    warn "[$f]" . ($abilities ? '' : '  (file tidak dikenal, dipakai ability view: PERIKSA)') . "\n";
    print "$_\n" for @log;

    if ($out !~ /use\s+Illuminate\\Support\\Facades\\Gate;/) {
        my @lines = split /\n/, $out, -1;
        my ($lastUse, $ns) = (-1, -1);
        for my $n (0 .. $#lines) {
            last if $lines[$n] =~ /^(?:abstract\s+|final\s+)?class\s/;
            $ns = $n if $lines[$n] =~ /^namespace\s/;
            $lastUse = $n if $lines[$n] =~ /^use\s+[^;]+;\s*$/;
        }
        if ($lastUse >= 0) { splice @lines, $lastUse + 1, 0, 'use Illuminate\Support\Facades\Gate;'; }
        elsif ($ns >= 0)   { splice @lines, $ns + 1, 0, '', 'use Illuminate\Support\Facades\Gate;'; }
        else               { die "$f: tidak ketemu tempat untuk import Gate\n"; }
        $out = join "\n", @lines;
        print "  + use Illuminate\\Support\\Facades\\Gate;\n";
    }

    $changed++;
    if ($apply) {
        copy($path, "$backup/$f") or die "backup gagal: $!";
        open(my $o, '>', $path) or die "$path: $!";
        print $o $out; close $o;
    }
}
closedir $dh;

print "\n";
print $apply ? "Diterapkan pada $changed file. Cadangan: $backup\n"
             : "Rencana: $changed file akan diubah. Jalankan lagi dengan --apply untuk menerapkan.\n";
if (@leftover) {
    print "\nPERLU DICEK MANUAL (masih ada abort_unless yang polanya tidak dikenali):\n";
    print "  - $_\n" for @leftover;
}
