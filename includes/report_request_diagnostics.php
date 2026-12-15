<?php
/** Correlate failures without logging credentials, payloads, SQL or exception text. */
function reportFailureDiagnostic(string $requestId,string $endpoint,int $status,?Throwable $error=null,?array $fatal=null): string {
    $fields=['Report backend:','request='.$requestId,'endpoint='.$endpoint,'status='.$status];
    if($error){$fields[]='type='.get_class($error);$fields[]='code='.(int)$error->getCode();$fields[]='file='.basename($error->getFile());$fields[]='line='.$error->getLine();}
    elseif($fatal){$fields[]='fatal_type='.(int)$fatal['type'];$fields[]='file='.basename($fatal['file']);$fields[]='line='.(int)$fatal['line'];}
    return implode(' ',$fields);
}
