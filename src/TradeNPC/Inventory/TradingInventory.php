<?php

namespace TradeNPC\Inventory;

use TradeNPC\TradeNPC;
use pocketmine\inventory\SimpleInventory;
use pocketmine\inventory\InventoryHolder;
use pocketmine\item\Item;
use pocketmine\item\VanillaItems;
use pocketmine\network\mcpe\protocol\types\inventory\WindowTypes;
use pocketmine\entity\Human;
use pocketmine\inventory\transaction\action\validator\CallbackSlotValidator;

class TradingInventory extends SimpleInventory implements InventoryHolder {

    private TradeNPC $plugin;
    private Human $npc;
    private string $npcId;
    private int $selectedTradeId = 0;

    public function __construct(TradeNPC $plugin, Human $npc, string $npcId) {
        parent::__construct(3);
        $this->plugin = $plugin;
        $this->npc = $npc;
        $this->npcId = $npcId;
        
        $this->validators->add(new CallbackSlotValidator(function(\pocketmine\inventory\Inventory $inventory, Item $item, int $slot): ?\pocketmine\inventory\transaction\TransactionValidationException {
            if ($slot === 1) {
                return new \pocketmine\inventory\transaction\TransactionValidationException("This slot is read-only");
            }
            return null;
        }));
    }

    public function getHolder() : Human {
        return $this->npc;
    }

    public function getName() : string {
        return "Trading";
    }

    public function getNetworkType() : int {
        return WindowTypes::CONTAINER;
    }

    public function setTrade(int $tradeId): void {
        $this->selectedTradeId = $tradeId;
        
        $trade = $this->plugin->getTradeManager()->getTrade($this->npcId, $tradeId);
        if ($trade === null) {
            $this->setItem(0, VanillaItems::AIR());
            $this->setItem(1, VanillaItems::AIR());
            $this->setItem(2, VanillaItems::AIR());
            return;
        }

        $this->setItem(0, VanillaItems::AIR());
        
        $receiveItem = $this->parseItem($trade["receive"]["item"] ?? "", $trade["receive"]["amount"] ?? 1);
        if ($receiveItem !== null) {
            $this->setItem(1, $receiveItem);
        } else {
            $this->setItem(1, VanillaItems::AIR());
        }
        
        $this->setItem(2, VanillaItems::AIR());
    }

    private function parseItem(string $itemString, int $amount): ?Item {
        try {
            $item = \pocketmine\item\StringToItemParser::getInstance()->parse($itemString);
            if ($item === null) {
                return null;
            }
            $item->setCount($amount);
            return $item;
        } catch (\Exception $e) {
            return null;
        }
    }

    public function getInventory() : \pocketmine\inventory\Inventory {
        return $this;
    }

    public function getSelectedTradeId(): int {
        return $this->selectedTradeId;
    }
}
