<?php
// El. laiškų siuntimas. Kiekvienas laiškas įrašomas į lentelę „laiskai“,
// o jei nustatymuose nurodytas SMTP serveris - išsiunčiamas per jį.
require_once __DIR__ . '/lib.php';

function siusti_laiska($kam, $tema, $turinys)
{
    $issiustas = smtp_siusti($kam, $tema, $turinys) ? 1 : 0;
    db()->prepare('INSERT INTO laiskai (gavejas, tema, turinys, issiustas, sukurta) VALUES (?, ?, ?, ?, ?)')
        ->execute([$kam, $tema, $turinys, $issiustas, date('Y-m-d H:i:s')]);
    return $issiustas;
}

function smtp_siusti($kam, $tema, $turinys)
{
    $serveris = nustatymas('smtp_serveris');
    if ($serveris === '') {
        return false;
    }
    $prievadas = (int)nustatymas('smtp_prievadas', '1025');
    $nuo = nustatymas('smtp_siuntejas', 'portalas@portalas.lt');
    $vardas = nustatymas('smtp_vartotojas');
    $slapt = nustatymas('smtp_slaptazodis');

    $s = @fsockopen(($prievadas === 465 ? 'ssl://' : '') . $serveris, $prievadas, $kodas, $klaida, 5);
    if (!$s) {
        return false;
    }
    stream_set_timeout($s, 5);
    $skaityti = function () use ($s) {
        $ats = '';
        while (($eil = fgets($s, 515)) !== false) {
            $ats .= $eil;
            if (isset($eil[3]) && $eil[3] === ' ') {
                break;
            }
        }
        return $ats;
    };
    $komanda = function ($k) use ($s, $skaityti) {
        @fwrite($s, $k . "\r\n");
        return $skaityti();
    };

    if (substr($skaityti(), 0, 3) !== '220') {   // serveris neatsakė kaip SMTP
        fclose($s);
        return false;
    }
    $komanda('EHLO localhost');
    if ($vardas !== '') {
        $komanda('AUTH LOGIN');
        $komanda(base64_encode($vardas));
        if (substr($komanda(base64_encode($slapt)), 0, 3) !== '235') {
            fclose($s);
            return false;
        }
    }
    $komanda("MAIL FROM:<$nuo>");
    if (substr($komanda("RCPT TO:<$kam>"), 0, 1) !== '2') {
        fclose($s);
        return false;
    }
    $komanda('DATA');
    $laiskas = "From: Portalas buriuotojams <$nuo>\r\n"
        . "To: <$kam>\r\n"
        . 'Subject: =?UTF-8?B?' . base64_encode($tema) . "?=\r\n"
        . "MIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
        . chunk_split(base64_encode($turinys)) . '.';
    $ats = $komanda($laiskas);
    $komanda('QUIT');
    fclose($s);
    return substr($ats, 0, 3) === '250';
}
