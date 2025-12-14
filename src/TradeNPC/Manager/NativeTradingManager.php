<?php

namespace TradeNPC\Manager;

use TradeNPC\TradeNPC;
use pocketmine\player\Player;
use pocketmine\entity\Human;
use pocketmine\network\mcpe\protocol\ContainerOpenPacket;
use pocketmine\network\mcpe\protocol\types\inventory\WindowTypes;

class NativeTradingManager {

    private TradeNPC $plugin;
    private array $openTrades = [];

    public function __construct(TradeNPC $plugin) {
        $this->plugin = $plugin;
    }

    public function openTradingWindow(Player $player, Human $npc, string $npcId, int $tradeId = 0): void {
        $trades = $this->plugin->getTradeManager()->getNPCTrades($npcId);
        if (empty($trades)) {
            $player->sendMessage($this->plugin->getMessage("trade_not_available"));
            return;
        }

        if ($tradeId === 0) {
            $trade = $trades[0];
            $tradeId = $trade["id"] ?? 1;
        }

        $session = $player->getNetworkSession();
        $invManager = $session->getInvManager();
        
        if ($invManager === null) {
            return;
        }

        $tradingInventory = new \TradeNPC\Inventory\TradingInventory($this->plugin, $npc, $npcId);
        $tradingInventory->setTrade($tradeId);
        
        $npcName = $this->plugin->getNPCManager()->getNPCName($npcId) ?? "Marchand";
        
        $callback = function(int $windowId, \pocketmine\inventory\Inventory $inventory) use ($npc, $player, $npcName): ?array {
            if ($inventory instanceof \TradeNPC\Inventory\TradingInventory) {
                $containerOpen = ContainerOpenPacket::entityInv(
                    $windowId,
                    WindowTypes::CONTAINER,
                    $npc->getId()
                );
                
                return [$containerOpen];
            }
            return null;
        };
        
        $invManager->getContainerOpenCallbacks()->add($callback);
        
        $player->setCurrentWindow($tradingInventory);
        
        $invManager->getContainerOpenCallbacks()->remove($callback);
        
        $windowId = $invManager->getWindowId($tradingInventory);
        if ($windowId === null) {
            $windowId = 100;
        }

        $this->openTrades[$player->getName()] = [
            "npcId" => $npcId,
            "tradeId" => $tradeId,
            "windowId" => $windowId,
            "npc" => $npc,
            "inventory" => $tradingInventory
        ];

        $trade = $this->plugin->getTradeManager()->getTrade($npcId, $tradeId);
        if ($trade !== null) {
            $giveItem = $this->parseItem($trade["give"]["item"] ?? "", $trade["give"]["amount"] ?? 1);
            $receiveItem = $this->parseItem($trade["receive"]["item"] ?? "", $trade["receive"]["amount"] ?? 1);
            $price = $trade["price"] ?? 0;
            
            $giveName = $giveItem !== null ? $giveItem->getName() : "?";
            $receiveName = $receiveItem !== null ? $receiveItem->getName() : "?";
            $priceText = $price > 0 ? " + $" . number_format($price, 2) : "";
            
            $player->sendMessage("§6[$npcName] §7Placez §e{$giveName} x{$trade["give"]["amount"]} §7dans le premier slot pour recevoir §a{$receiveName} x{$trade["receive"]["amount"]}$priceText");
        }
    }

    private function parseItem(string $itemString, int $amount): ?\pocketmine\item\Item {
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

    public function getOpenTrade(Player $player): ?array {
        return $this->openTrades[$player->getName()] ?? null;
    }

    public function closeTrade(Player $player): void {
        unset($this->openTrades[$player->getName()]);
    }
}
