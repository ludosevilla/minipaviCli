<?php
/**
 * @file MiniAPISncf.php
 * @author Jean-arthur SILVE <contact@minipavi.fr>
 * @version 1.0 Novembre 2023
 *
 * Communication basique avec l'API SNCF
 *
 * Clé d'accès à l'API SNCF
 * A demander sur https://numerique.sncf.com/startup/api/
 *
 * Modifié pour tenir compte des modifs de l'API du 24/11/2026
 */

define('MINISNCF_KEY','Indiquez ici votre clé a l API SNCF');

class MiniAPISncf {

	/******************************
	/**
	/** Récupère la liste des gares
	/**
	/******************************/
	

	static function GetGares($search) {
		$search=preg_replace("/'/","\\'",$search);
		$search = urlencode($search);
		$urlToCall = "https://api.sncf.com/v1/coverage/sncf/places?q=$search&type[]=stop_area&count=99&disable_geojson=true";		

		
		$ch = curl_init( $urlToCall );
		curl_setopt( $ch, CURLOPT_RETURNTRANSFER, true );
		curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5); 
		curl_setopt($ch, CURLOPT_TIMEOUT, 20);
		curl_setopt( $ch, CURLOPT_FOLLOWLOCATION, true);
		curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_ANY);
		curl_setopt($ch, CURLOPT_USERPWD, MINISNCF_KEY);
		$result = curl_exec($ch);
		curl_close($ch);		
		if ($result===false) {
			return false;
		}
		
		$tab=json_decode($result,true,10,JSON_INVALID_UTF8_SUBSTITUTE);
		
		$tab = $tab['places'];
		
		$tGares=array();
		$numGares=0;

		foreach ($tab as $place) {
			foreach(@$place['stop_area']['physical_modes'] as $mode) {
				if (@$mode['id']=='physical_mode:LocalTrain' || @$mode['id']=='physical_mode:LongDistanceTrain') {
					$tGares[$numGares]['id'][0] = $place['id'];
					$tGares[$numGares]['name'] = $place['name'];
					$numGares++;
					break;
				}
			}
		}
		return $tGares;
	}
	
	

	/******************************
	/**
	/** Récupère les arrivées des gares
	/** dont l'identifiant stop_area est dans le tableau $tStopeAreasId
	/**
	/******************************/
	
	
	static function getRTArrivals($tStopeAreasId) {
		$tArrivals=array();
		$numArr=0;
		foreach($tStopeAreasId as $stop_area) {
			$urlToCall = "https://api.sncf.com/v1/coverage/sncf/stop_areas/$stop_area/arrivals";
			
			$params = [
				'data_freshness' => 'realtime',
				'filter' => 'physical_mode.id=physical_mode:LocalTrain or physical_mode.id=physical_mode:LongDistanceTrain or physical_mode.id=physical_mode:RapidTransit',
			];

			$urlToCall = $urlToCall . '?' . http_build_query($params);
			
			
			$ch = curl_init( $urlToCall );
			curl_setopt( $ch, CURLOPT_RETURNTRANSFER, true );
			curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5); 
			curl_setopt($ch, CURLOPT_TIMEOUT, 20);
			curl_setopt( $ch, CURLOPT_FOLLOWLOCATION, true);
			curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_ANY);
			curl_setopt($ch, CURLOPT_USERPWD, MINISNCF_KEY);
			$result = curl_exec($ch);
			curl_close($ch);
			if ($result===false) {
				return false;
			}
			
			$tab=json_decode($result,true,15,JSON_INVALID_UTF8_SUBSTITUTE);
			
			
			foreach($tab['arrivals'] as $departure) {
				$tArrivals[$numArr]['direction']=$departure['display_informations']['name'];
				$tArrivals[$numArr]['direction2']=$departure['display_informations']['direction'];
				$tArrivals[$numArr]['commercial_mode']=$departure['display_informations']['commercial_mode'];
				$tArrivals[$numArr]['trip_short_name']=$departure['display_informations']['trip_short_name'];
				$tArrivals[$numArr]['arrival_date_time']=substr($departure['stop_date_time']['arrival_date_time'],6,2).'/'.substr($departure['stop_date_time']['arrival_date_time'],4,2).' '.substr($departure['stop_date_time']['arrival_date_time'],9,2).':'.substr($departure['stop_date_time']['arrival_date_time'],11,2);
				if (isset($departure['stop_date_time']['base_arrival_date_time'])) {
					$tArrivals[$numArr]['base_arrival_date_time']=substr($departure['stop_date_time']['base_arrival_date_time'],6,2).'/'.substr($departure['stop_date_time']['base_arrival_date_time'],4,2).' '.substr($departure['stop_date_time']['base_arrival_date_time'],9,2).':'.substr($departure['stop_date_time']['base_arrival_date_time'],11,2);
				} else {
					$tArrivals[$numArr]['base_arrival_date_time']=$tArrivals[$numArr]['arrival_date_time'];
				}
				
				if (strpos(@$departure['route']['direction']['id'],$uicCode)!==false) {
						$tArrivals[$numArr]['direction2']='TERMINUS';
				}
				$numArr++;
			}
			
			
			
		}
		return $tArrivals;

	}
	

	/******************************
	/**
	/** Récupère les départs des gares
	/** dont l'identifiant stop_area est dans le tableau $tStopeAreasId
	/**
	/******************************/

	static function getRTDepartures($tStopeAreasId) {
		$tDeparture=array();
		$numDep=0;
		
		
		foreach($tStopeAreasId as $stop_area) {
			$urlToCall = "https://api.sncf.com/v1/coverage/sncf/stop_areas/$stop_area/departures";
			

			$params = [
				'data_freshness' => 'realtime',
				'filter' => 'physical_mode.id=physical_mode:LocalTrain or physical_mode.id=physical_mode:LongDistanceTrain or physical_mode.id=physical_mode:RapidTransit',
			];

			$urlToCall = $urlToCall . '?' . http_build_query($params);
			
			
			$ch = curl_init( $urlToCall );
			curl_setopt( $ch, CURLOPT_RETURNTRANSFER, true );
			curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10); 
			curl_setopt($ch, CURLOPT_TIMEOUT, 20);
			curl_setopt( $ch, CURLOPT_FOLLOWLOCATION, true);
			curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_ANY);
			curl_setopt($ch, CURLOPT_USERPWD, MINISNCF_KEY);
			$result = curl_exec($ch);
			curl_close($ch);
			if ($result===false) {
				return false;
			}
			
			$tab=json_decode($result,true,15,JSON_INVALID_UTF8_SUBSTITUTE);
			
			foreach($tab['departures'] as $departure) {
				
				$tDeparture[$numDep]['direction']=$departure['display_informations']['name'];
				$tDeparture[$numDep]['direction2']=$departure['display_informations']['direction'];
				$tDeparture[$numDep]['commercial_mode']=$departure['display_informations']['commercial_mode'];
				$tDeparture[$numDep]['trip_short_name']=$departure['display_informations']['trip_short_name'];
				$tDeparture[$numDep]['departure_date_time']=substr($departure['stop_date_time']['departure_date_time'],6,2).'/'.substr($departure['stop_date_time']['departure_date_time'],4,2).' '.substr($departure['stop_date_time']['departure_date_time'],9,2).':'.substr($departure['stop_date_time']['departure_date_time'],11,2);
				if (isset($departure['stop_date_time']['base_departure_date_time'])) {
					$tDeparture[$numDep]['base_departure_date_time']=substr($departure['stop_date_time']['base_departure_date_time'],6,2).'/'.substr($departure['stop_date_time']['base_departure_date_time'],4,2).' '.substr($departure['stop_date_time']['base_departure_date_time'],9,2).':'.substr($departure['stop_date_time']['base_departure_date_time'],11,2);
				} else {
					$tDeparture[$numDep]['base_departure_date_time'] = $tDeparture[$numDep]['departure_date_time'];
				}
				$numDep++;
			}
		}
		return $tDeparture;
	}
	
}
?>
