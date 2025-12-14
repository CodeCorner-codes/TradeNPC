<?php

namespace TradeNPC;

use TradeNPC\Manager\TradeManager;
use TradeNPC\Manager\NPCManager;
use TradeNPC\Manager\EconomyHelper;
use TradeNPC\Manager\NativeTradingManager;
use TradeNPC\Commands\TradeNPCCommand;
use TradeNPC\Commands\TradeAdminCommand;
use TradeNPC\Listener\TradeNPCListener;
use pocketmine\plugin\PluginBase;
use pocketmine\utils\Config;

class TradeNPC extends PluginBase {

    private ?TradeManager $tradeManager = null;
    private ?NPCManager $npcManager = null;
    private ?EconomyHelper $economyHelper = null;
    private ?NativeTradingManager $nativeTradingManager = null;
    private ?Config $tradesConfig = null;
    private ?Config $npcsConfig = null;

    public function onEnable(): void {
        $this->saveResource("config.yml");
        $this->saveResource("trades.yml");
        $this->saveResource("npcs.yml");
        
        $this->tradesConfig = new Config($this->getDataFolder() . "trades.yml", Config::YAML);
        $this->npcsConfig = new Config($this->getDataFolder() . "npcs.yml", Config::YAML, ["npcs" => []]);
        
        $this->economyHelper = new EconomyHelper($this);
        $this->tradeManager = new TradeManager($this);
        $this->npcManager = new NPCManager($this);
        $this->nativeTradingManager = new NativeTradingManager($this);
        
        $this->getServer()->getCommandMap()->register("tradenpc", new TradeNPCCommand($this));
        $this->getServer()->getCommandMap()->register("tradenpcadmin", new TradeAdminCommand($this));
        
        $listener = new TradeNPCListener($this);
        $this->getServer()->getPluginManager()->registerEvents($listener, $this);
        
        $this->getScheduler()->scheduleDelayedTask(new \pocketmine\scheduler\ClosureTask(function(): void {
            $this->spawnAllNPCsOnStartup();
        }), 20);
        
        $this->getLogger()->info("§a[TradeNPC] Plugin activé avec succès !");
    }

    public function onDisable(): void {
        if ($this->tradeManager !== null) {
            $this->tradeManager->saveAll();
        }
        if ($this->npcManager !== null) {
            $this->npcManager->saveAll();
        }
        if ($this->tradesConfig !== null) {
            $this->tradesConfig->save();
        }
        if ($this->npcsConfig !== null) {
            $this->npcsConfig->save();
        }
        $this->getLogger()->info("§c[TradeNPC] Plugin désactivé.");
    }

    public function getTradeManager(): ?TradeManager {
        return $this->tradeManager;
    }

    public function getNPCManager(): ?NPCManager {
        return $this->npcManager;
    }

    public function getTradesConfig(): ?Config {
        return $this->tradesConfig;
    }

    public function getNPCsConfig(): ?Config {
        return $this->npcsConfig;
    }

    public function getEconomyHelper(): ?EconomyHelper {
        return $this->economyHelper;
    }

    public function getNativeTradingManager(): ?NativeTradingManager {
        return $this->nativeTradingManager;
    }

    public function getUI(): \TradeNPC\UI\TradeUI {
        return new \TradeNPC\UI\TradeUI($this);
    }


    public function getMessage(string $key, array $replacements = [], bool $withPrefix = true): string {
        $prefix = $this->getConfig()->getNested("messages.prefix", "§6[TradeNPC] §f");
        $message = $this->getConfig()->getNested("messages.$key", "");
        
        if (empty($message)) {
            return ($withPrefix ? $prefix : "") . "Message introuvable: $key";
        }
        
        foreach ($replacements as $placeholder => $value) {
            $message = str_replace("{" . $placeholder . "}", (string)$value, $message);
        }
        
        return ($withPrefix ? $prefix : "") . $message;
    }
    private function spawnAllNPCsOnStartup(): void {
        $npcManager = $this->getNPCManager();
        if ($npcManager === null) {
            $this->getLogger()->error("§c[TradeNPC] NPCManager est null !");
            return;
        }

        $allNPCs = $npcManager->getAllNPCs();
        if (empty($allNPCs)) {
            $this->getLogger()->info("§e[TradeNPC] Aucun NPC à spawner.");
            return;
        }

        $this->getLogger()->info("§a[TradeNPC] Tentative de spawn de " . count($allNPCs) . " NPC(s)...");
        
        $npcManager->spawnAllAvailableNPCs();
        
        $failedNPCs = [];
        
        foreach ($allNPCs as $npcId) {
            $spawnedNPC = $npcManager->getSpawnedNPC($npcId);
            if ($spawnedNPC === null || $spawnedNPC->isClosed()) {
                $failedNPCs[] = $npcId;
            }
        }
        
        $spawnedCount = count($allNPCs) - count($failedNPCs);
        if ($spawnedCount > 0) {
            $this->getLogger()->info("§a[TradeNPC] $spawnedCount NPC(s) spawné(s) avec succès.");
        }
        
        if (!empty($failedNPCs)) {
            $this->getLogger()->info("§e[TradeNPC] " . count($failedNPCs) . " NPC(s) en attente de chargement de monde...");
            
            $this->getScheduler()->scheduleDelayedTask(new \pocketmine\scheduler\ClosureTask(function() use ($failedNPCs, $npcManager): void {
                $this->retrySpawnNPCs($failedNPCs, $npcManager, 1);
            }), 40);
        }
    }


    private function retrySpawnNPCs(array $failedNPCs, \TradeNPC\Manager\NPCManager $npcManager, int $attempt): void {
        if (empty($failedNPCs)) {
            return;
        }

        $stillFailed = [];
        
        foreach ($failedNPCs as $npcId) {
            $location = $npcManager->getNPCLocation($npcId);
            if ($location === null) {
                $this->getLogger()->warning("§c[TradeNPC] NPC '$npcId' n'a pas de location configurée !");
                continue;
            }
            
            $world = $this->getServer()->getWorldManager()->getWorldByName($location["world"]);
            if ($world === null) {
                $stillFailed[] = $npcId;
                continue;
            }
            
            $chunkX = $location["x"] >> 4;
            $chunkZ = $location["z"] >> 4;
            if (!$world->isChunkLoaded($chunkX, $chunkZ)) {
                $world->loadChunk($chunkX, $chunkZ);
                if (!$world->isChunkLoaded($chunkX, $chunkZ)) {
                    $stillFailed[] = $npcId;
                    continue;
                }
            }
            
            $spawnedNPC = $npcManager->getSpawnedNPC($npcId);
            if ($spawnedNPC === null || $spawnedNPC->isClosed()) {
                if ($npcManager->spawnNPC($npcId)) {
                    $this->getLogger()->info("§a[TradeNPC] NPC '$npcId' spawné avec succès (tentative $attempt).");
                } else {
                    $stillFailed[] = $npcId;
                }
            }
        }
        
        if (!empty($stillFailed) && $attempt < 5) {
            $this->getScheduler()->scheduleDelayedTask(new \pocketmine\scheduler\ClosureTask(function() use ($stillFailed, $npcManager, $attempt): void {
                $this->retrySpawnNPCs($stillFailed, $npcManager, $attempt + 1);
            }), 40);
        } elseif (!empty($stillFailed)) {
            $this->getLogger()->warning("§c[TradeNPC] Impossible de spawner " . count($stillFailed) . " NPC(s) après 5 tentatives : " . implode(", ", $stillFailed));
        }
    }
}

