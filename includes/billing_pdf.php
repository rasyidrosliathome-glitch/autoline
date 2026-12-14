<?php
// Minimal dependency-free PDF writer, standard Helvetica with WinAnsi encoding.
function billing_pdf(array $lines):string{
 $pages=array_chunk($lines,42);$objects=[1=>'<< /Type /Catalog /Pages 2 0 R >>',3=>'<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>'];$kids=[];
 foreach($pages as $k=>$page){$n=4+$k*2;$kids[]="$n 0 R";$stream="BT /F1 19 Tf 0.10 0.15 0.22 rg 48 790 Td (AUTOLINE) Tj /F1 10 Tf 0 -28 Td\n";foreach($page as $line){$line=iconv('UTF-8','Windows-1252//TRANSLIT',(string)$line)?:'';$line=preg_replace('/[\x00-\x1f]/',' ',$line);$line=str_replace(['\\','(',')'],['\\\\','\\(','\\)'],$line);$stream.="($line) Tj 0 -16 Td\n";}$stream.="ET\n";$objects[$n]='<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 3 0 R >> >> /Contents '.($n+1).' 0 R >>';$objects[$n+1]='<< /Length '.strlen($stream)." >>\nstream\n".$stream.'endstream';}
 $objects[2]='<< /Type /Pages /Count '.count($pages).' /Kids ['.implode(' ',$kids).'] >>';ksort($objects);$pdf="%PDF-1.4\n";$offset=[0];foreach($objects as $n=>$o){$offset[$n]=strlen($pdf);$pdf.="$n 0 obj\n$o\nendobj\n";}$xref=strlen($pdf);$pdf.="xref\n0 ".count($offset)."\n0000000000 65535 f \n";for($i=1;$i<count($offset);$i++)$pdf.=sprintf("%010d 00000 n \n",$offset[$i]);return $pdf.'trailer << /Size '.count($offset)." /Root 1 0 R >>\nstartxref\n$xref\n%%EOF\n";
}
