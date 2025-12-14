<?php

namespace TradeNPC\Manager;

use TradeNPC\TradeNPC;
use pocketmine\player\Player;
use pocketmine\item\Item;
use pocketmine\item\StringToItemParser;
use pocketmine\utils\Config;

class TradeManager {

    private TradeNPC $plugin;
    private array $cooldowns = [];

    public function __construct(TradeNPC $plugin) {
        $this->plugin = $plugin;
    }
    public function executeTrade(Player $player, string $npcId, int $tradeId): bool {
        $npcData = $this->getNPCData($npcId);
        if ($npcData === null) {
            $player->sendMessage($this->plugin->getMessage("trade_npc_not_found"));
            return false;
        }

        $trade = $this->getTrade($npcId, $tradeId);
        if ($trade === null) {
            $player->sendMessage($this->plugin->getMessage("trade_not_available"));
            return false;
        }

        $cooldownKey = $player->getName() . ":" . $npcId . ":" . $tradeId;
        if (isset($this->cooldowns[$cooldownKey])) {
            $cooldown = $this->plugin->getConfig()->getNested("settings.trade_cooldown", 1);
            if (time() - $this->cooldowns[$cooldownKey] < $cooldown) {
                return false;
            }
        }

        $giveItem = $this->parseItem($trade["give"]["item"], $trade["give"]["amount"]);
        if ($giveItem === null) {
            $player->sendMessage($this->plugin->getMessage("trade_failed"));
            return false;
        }

        $inventory = $player->getInventory();
        if (!$inventory->contains($giveItem)) {
            $player->sendMessage($this->plugin->getMessage("trade_not_enough_items"));
            return false;
        }

        $price = $trade["price"] ?? 0;
        if ($price > 0) {
            $economy = $this->plugin->getEconomyHelper();
            if (!$economy->isAvailable()) {
                $player->sendMessage($this->plugin->getMessage("trade_failed"));
                return false;
            }

            $balance = $economy->getBalance($player);
            if ($balance < $price) {
                $needed = $price - $balance;
                $player->sendMessage($this->plugin->getMessage("trade_not_enough_money", ["amount" => number_format($needed, 2)]));
                return false;
            }
        }

        $receiveItem = $this->parseItem($trade["receive"]["item"], $trade["receive"]["amount"]);
        if ($receiveItem === null) {
            $player->sendMessage($this->plugin->getMessage("trade_failed"));
            return false;
        }

        if (!$inventory->canAddItem($receiveItem)) {
            $player->sendMessage($this->plugin->getMessage("trade_inventory_full"));
            return false;
        }

        $inventory->removeItem($giveItem);
        $inventory->addItem($receiveItem);

        if ($price > 0) {
            $economy = $this->plugin->getEconomyHelper();
            $economy->removeMoney($player, $price);
        }

        $this->cooldowns[$cooldownKey] = time();

        if ($this->plugin->getConfig()->getNested("settings.show_particles", true)) {
            $player->getWorld()->addParticle($player->getPosition(), new \pocketmine\world\particle\HappyVillagerParticle());
        }

        $player->getWorld()->addSound($player->getPosition(), new \pocketmine\world\sound\NoteSound(\pocketmine\world\sound\NoteInstrument::PLING, 15));

        $player->sendMessage($this->plugin->getMessage("trade_success"));
        return true;
    }
    public function getNPCData(string $npcId): ?array {
        $npcs = $this->plugin->getNPCsConfig()->get("npcs", []);
        return $npcs[$npcId] ?? null;
    }
    public function getTrade(string $npcId, int $tradeId): ?array {
        $npcData = $this->getNPCData($npcId);
        if ($npcData === null) {
            return null;
        }

        $trades = $npcData["trades"] ?? [];
        foreach ($trades as $trade) {
            if (($trade["id"] ?? 0) === $tradeId) {
                return $trade;
            }
        }

        return null;
    }
    public function getNPCTrades(string $npcId): array {
        $npcData = $this->getNPCData($npcId);
        if ($npcData === null) {
            return [];
        }

        return $npcData["trades"] ?? [];
    }
    public function addTrade(string $npcId, array $trade): int {
        $npcs = $this->plugin->getNPCsConfig()->get("npcs", []);
        
        if (!isset($npcs[$npcId])) {
            return -1;
        }

        $trades = $npcs[$npcId]["trades"] ?? [];
        $newId = 1;
        foreach ($trades as $t) {
            $id = $t["id"] ?? 0;
            if ($id >= $newId) {
                $newId = $id + 1;
            }
        }

        $trade["id"] = $newId;
        $trades[] = $trade;
        $npcs[$npcId]["trades"] = $trades;
        
        $this->plugin->getNPCsConfig()->set("npcs", $npcs);
        $this->plugin->getNPCsConfig()->save();

        return $newId;
    }
    public function removeTrade(string $npcId, int $tradeId): bool {
        $npcs = $this->plugin->getNPCsConfig()->get("npcs", []);
        
        if (!isset($npcs[$npcId])) {
            return false;
        }

        $trades = $npcs[$npcId]["trades"] ?? [];
        $found = false;
        
        foreach ($trades as $key => $trade) {
            if (($trade["id"] ?? 0) === $tradeId) {
                unset($trades[$key]);
                $found = true;
                break;
            }
        }

        if ($found) {
            $npcs[$npcId]["trades"] = array_values($trades);
            $this->plugin->getNPCsConfig()->set("npcs", $npcs);
            $this->plugin->getNPCsConfig()->save();
        }

        return $found;
    }
    private function parseItem(string $itemString, int $amount): ?Item {
        try {
            $item = StringToItemParser::getInstance()->parse($itemString);
            if ($item === null) {
                return null;
            }
            $item->setCount($amount);
            return $item;
        } catch (\Exception $e) {
            return null;
        }
    }
    public function saveAll(): void {
    }
}
