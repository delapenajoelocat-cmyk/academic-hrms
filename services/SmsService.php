<?php
declare(strict_types=1);

final class SmsService
{
    public function __construct(private ?PDO $db = null)
    {
        $this->db ??= getDatabaseConnection();
    }

    public function send(string $phone, string $message, string $eventType): bool
    {
        $phone = trim($phone);
        $message = trim($message);
        if ($phone === '' || $message === '') return false;

        $provider = strtolower(trim((string)(getenv('SMS_PROVIDER') ?: 'disabled')));
        $status = 'Skipped';
        $providerMessageId = '';
        $error = '';

        if ($provider === 'webhook') {
            [$status, $providerMessageId, $error] = $this->sendWebhook($phone, $message);
        } elseif ($provider === 'twilio') {
            [$status, $providerMessageId, $error] = $this->sendTwilio($phone, $message);
        } else {
            $error = 'SMS provider is disabled.';
        }

        if ($this->db) {
            try {
                $stmt = $this->db->prepare('INSERT INTO sms_logs(id,recipient_phone,message,event_type,provider,status,provider_message_id,error_message) VALUES(:id,:phone,:message,:event_type,:provider,:status,:provider_message_id,:error_message)');
                $stmt->execute([
                    'id' => generateUuid(),
                    'phone' => substr($phone, 0, 50),
                    'message' => substr($message, 0, 1000),
                    'event_type' => substr($eventType, 0, 100),
                    'provider' => substr($provider, 0, 50),
                    'status' => $status,
                    'provider_message_id' => substr($providerMessageId, 0, 200),
                    'error_message' => substr($error, 0, 500),
                ]);
            } catch (Throwable $logError) {
                error_log('SMS log write failed: '.$logError->getMessage());
            }
        }
        return $status === 'Sent';
    }

    private function sendWebhook(string $phone, string $message): array
    {
        $url = trim((string)(getenv('SMS_WEBHOOK_URL') ?: ''));
        $token = trim((string)(getenv('SMS_WEBHOOK_TOKEN') ?: ''));
        if ($url === '' || !function_exists('curl_init')) return ['Failed','', 'SMS webhook is not configured.'];
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>json_encode(['to'=>$phone,'message'=>$message]),CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>15,CURLOPT_HTTPHEADER=>array_filter(['Content-Type: application/json',$token !== '' ? 'Authorization: Bearer '.$token : null])]);
        $raw=curl_exec($ch);$http=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);$error=curl_error($ch);curl_close($ch);
        if($raw===false||$http<200||$http>=300)return ['Failed','',$error?:'SMS provider returned HTTP '.$http];
        $data=json_decode($raw,true);return ['Sent',(string)($data['message_id']??$data['sid']??''),''];
    }

    private function sendTwilio(string $phone, string $message): array
    {
        $sid=trim((string)(getenv('TWILIO_ACCOUNT_SID')?:''));$token=trim((string)(getenv('TWILIO_AUTH_TOKEN')?:''));$from=trim((string)(getenv('TWILIO_FROM')?:''));
        if($sid===''||$token===''||$from===''||!function_exists('curl_init'))return ['Failed','','Twilio is not configured.'];
        $url='https://api.twilio.com/2010-04-01/Accounts/'.rawurlencode($sid).'/Messages.json';$ch=curl_init($url);
        curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_USERPWD=>$sid.':'.$token,CURLOPT_POSTFIELDS=>http_build_query(['To'=>$phone,'From'=>$from,'Body'=>$message]),CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>15]);
        $raw=curl_exec($ch);$http=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);$error=curl_error($ch);curl_close($ch);
        if($raw===false||$http<200||$http>=300)return ['Failed','',$error?:'Twilio returned HTTP '.$http];$data=json_decode($raw,true);return ['Sent',(string)($data['sid']??''),''];
    }
}
