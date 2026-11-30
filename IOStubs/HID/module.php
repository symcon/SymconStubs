<?php

declare(strict_types=1);

class HID extends IPSModule
{
    private $eventQueue = [];

    public function Create()
    {
        parent::Create();

        $this->RegisterPropertyBoolean('Open', false);
        $this->RegisterPropertyInteger('DeviceVendorID', 0);
        $this->RegisterPropertyInteger('DeviceProductID', 0);
        $this->RegisterPropertyString('DeviceSerial', '');
    }

    public function ForwardData($JSONString)
    {
        parent::ForwardData($JSONString);

        $data = json_decode($JSONString, true);

        if (!isset($data['DataID'])) {
            throw new Exception('Invalid Data packet received');
        }

        switch ($data['DataID']) {
            case '{4A550680-80C5-4465-971E-BBF83205A02B}': /* HID_TX */
                $this->eventQueue[] = [
                    'EventID' => $data['EventID'] ?? 0,
                    'Buffer'  => mb_convert_encoding($data['Buffer'], 'ISO-8859-1', 'UTF-8')
                ];
                return '';
        }

        throw new Exception('Unsupported DataID received');
    }

    //Mimics HID_SendEvent of the kernel: The report is written to the device
    public function SendEvent(int $ReportID, string $Text): bool
    {
        $this->eventQueue[] = [
            'EventID' => $ReportID,
            'Buffer'  => $Text
        ];
        return true;
    }

    public function HasEvent(): bool
    {
        return count($this->eventQueue) > 0;
    }

    public function PeekEvent(): array
    {
        if (!$this->HasEvent()) {
            throw new Exception('There is not data available');
        }

        return $this->eventQueue[0];
    }

    public function PopEvent(): array
    {
        $result = $this->PeekEvent();
        array_shift($this->eventQueue);

        return $result;
    }

    //Simulates a report, which was received from the device
    public function PushEvent(int $EventID, string $Buffer): void
    {
        $this->SendDataToChildren(json_encode([
            'DataID'  => '{FD7FF32C-331E-4F6B-8BA8-F73982EF5AA7}', /* HID_RX */
            'EventID' => $EventID,
            'Buffer'  => mb_convert_encoding($Buffer, 'UTF-8', 'ISO-8859-1')
        ]));
    }
}
