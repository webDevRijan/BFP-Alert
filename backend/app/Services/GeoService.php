<?php
namespace App\Services;
final class GeoService
{
 public static function distanceKm(float $lat1,float $lon1,float $lat2,float $lon2): float
 {
  $r=6371.0088; $dLat=deg2rad($lat2-$lat1); $dLon=deg2rad($lon2-$lon1);
  $a=sin($dLat/2)**2+cos(deg2rad($lat1))*cos(deg2rad($lat2))*sin($dLon/2)**2;
  return $r*2*atan2(sqrt($a),sqrt(1-$a));
 }
}
