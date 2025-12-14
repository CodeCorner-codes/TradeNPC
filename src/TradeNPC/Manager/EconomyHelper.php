<?php

namespace TradeNPC\Manager;

use TradeNPC\TradeNPC;
use pocketmine\player\Player;
use pocketmine\plugin\Plugin;

class EconomyHelper {

    private TradeNPC $plugin;
    private ?Plugin $economyPlugin = null;

    public function __construct(TradeNPC $plugin) {
        $this->plugin = $plugin;
        $this->findEconomyPlugin();
    }

    private function findEconomyPlugin(): void {
        $pm = $this->plugin->getServer()->getPluginManager();
        
        $lucasEconomy = $pm->getPlugin("LucasEconomy");
        if ($lucasEconomy !== null && $lucasEconomy->isEnabled()) {
            $this->economyPlugin = $lucasEconomy;
            return;
        }

        $economyAPI = $pm->getPlugin("EconomyAPI");
        if ($economyAPI !== null && $economyAPI->isEnabled()) {
            $this->economyPlugin = $economyAPI;
            return;
        }
    }

    public function isAvailable(): bool {
        return $this->economyPlugin !== null;
    }

    public function getBalance(Player $player): float {
        if (!$this->isAvailable()) {
            return 0.0;
        }

        $pluginName = $this->economyPlugin->getName();
        
        if ($pluginName === "LucasEconomy") {
            return $this->economyPlugin->getMoney($player->getName());
        } elseif ($pluginName === "EconomyAPI") {
            return $this->economyPlugin->myMoney($player->getName());
        }

        return 0.0;
    }

    public function removeMoney(Player $player, float $amount): bool {
        if (!$this->isAvailable()) {
            return false;
        }

        $pluginName = $this->economyPlugin->getName();
        
        if ($pluginName === "LucasEconomy") {
            return $this->economyPlugin->reduceMoney($player->getName(), $amount);
        } elseif ($pluginName === "EconomyAPI") {
            return $this->economyPlugin->reduceMoney($player->getName(), $amount) === 1;
        }

        return false;
    }

    public function addMoney(Player $player, float $amount): bool {
        if (!$this->isAvailable()) {
            return false;
        }

        $pluginName = $this->economyPlugin->getName();
        
        if ($pluginName === "LucasEconomy") {
            return $this->economyPlugin->addMoney($player->getName(), $amount);
        } elseif ($pluginName === "EconomyAPI") {
            return $this->economyPlugin->addMoney($player->getName(), $amount) === 1;
        }

        return false;
    }
}
