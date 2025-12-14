<?php

namespace TradeNPC\Manager;

use TradeNPC\TradeNPC;
use pocketmine\player\Player;
use pocketmine\utils\Config;
use pocketmine\entity\Human;
use pocketmine\entity\Villager;
use pocketmine\entity\Zombie;
use pocketmine\entity\Skin;
use pocketmine\entity\Location;
use pocketmine\world\Position;
use pocketmine\entity\Entity;

class NPCManager {

    private TradeNPC $plugin;
    private array $npcLocations = [];
    private array $spawnedNPCs = [];

    public function __construct(TradeNPC $plugin) {
        $this->plugin = $plugin;
        $this->loadNPCs();
    }

    private function loadNPCs(): void {
        $npcs = $this->plugin->getNPCsConfig()->get("npcs", []);
        foreach ($npcs as $npcId => $npcData) {
            if (isset($npcData["location"])) {
                $this->npcLocations[$npcId] = $npcData["location"];
            }
        }
    }

    private function spawnAllNPCs(): void {
        foreach ($this->npcLocations as $npcId => $location) {
            $this->spawnNPC($npcId);
        }
    }

    public function createNPC(string $npcId, string $name, Player $player, string $skinType = "human"): bool {
        $npcs = $this->plugin->getNPCsConfig()->get("npcs", []);
        
        if (isset($npcs[$npcId])) {
            return false;
        }

        $pos = $player->getPosition();
        $npcs[$npcId] = [
            "name" => $name,
            "skin_type" => $skinType,
            "trades" => [],
            "location" => [
                "world" => $player->getWorld()->getFolderName(),
                "x" => $pos->getX(),
                "y" => $pos->getY(),
                "z" => $pos->getZ()
            ]
        ];

        $this->plugin->getNPCsConfig()->set("npcs", $npcs);
        $this->plugin->getNPCsConfig()->save();
        
        $this->npcLocations[$npcId] = $npcs[$npcId]["location"];

        $this->spawnNPC($npcId);

        return true;
    }

    public function spawnNPC(string $npcId): bool {
        if (!isset($this->npcLocations[$npcId])) {
            return false;
        }

        if (isset($this->spawnedNPCs[$npcId])) {
            $this->despawnNPC($npcId);
        }

        $location = $this->npcLocations[$npcId];
        $world = $this->plugin->getServer()->getWorldManager()->getWorldByName($location["world"]);
        
        if ($world === null) {
            $this->plugin->getLogger()->warning("§c[TradeNPC] Monde '{$location["world"]}' non trouvé pour le NPC '$npcId'");
            return false;
        }

        $chunkX = $location["x"] >> 4;
        $chunkZ = $location["z"] >> 4;
        if (!$world->isChunkLoaded($chunkX, $chunkZ)) {
            $world->loadChunk($chunkX, $chunkZ);
            if (!$world->isChunkLoaded($chunkX, $chunkZ)) {
                $this->plugin->getLogger()->warning("§c[TradeNPC] Impossible de charger le chunk ($chunkX, $chunkZ) pour le NPC '$npcId'");
                return false;
            }
        }

        $npcData = $this->plugin->getNPCsConfig()->getNested("npcs.$npcId", null);
        if ($npcData === null) {
            $this->plugin->getLogger()->warning("§c[TradeNPC] Données NPC introuvables pour '$npcId'");
            return false;
        }

        $npcName = $npcData["name"] ?? $npcId;
        $skinType = $npcData["skin_type"] ?? "human";
        $pos = new Position($location["x"], $location["y"], $location["z"], $world);

        $npcLocation = Location::fromObject($pos, $world, 0.0, 0.0);

        if ($skinType === "villager") {
            $npc = new Villager($npcLocation);
        } elseif ($skinType === "zombie") {
            $npc = new Zombie($npcLocation);
        } else {
            $skin = $this->createSkin($skinType);
            $npc = new Human($npcLocation, $skin);
        }

        $npc->setNameTag($npcName);
        $npc->setNameTagAlwaysVisible(true);
        $npc->setNameTagVisible(true);
        $npc->setCanSaveWithChunk(false);
        
        $npc->setMotion(\pocketmine\math\Vector3::zero());
        $npc->setNoClientPredictions(true);
        
        $npc->setMaxHealth(20);
        $npc->setHealth(20);

        $npc->spawnToAll();

        if ($npc instanceof Human) {
            $this->plugin->getScheduler()->scheduleDelayedTask(new \pocketmine\scheduler\ClosureTask(function() use ($npc): void {
                if (!$npc->isClosed() && $npc->isAlive()) {
                    $npc->sendSkin();
                }
            }), 5);
        }

        $this->spawnedNPCs[$npcId] = $npc;
        
        $this->plugin->getScheduler()->scheduleRepeatingTask(new \pocketmine\scheduler\ClosureTask(function() use ($npc, $npcId, $pos): void {
            if ($npc->isClosed() || !$npc->isAlive()) {
                return;
            }
            
            $currentPos = $npc->getPosition();
            if ($currentPos->distance($pos) > 0.1) {
                $npc->teleport($pos);
            }
            
            $npc->setMotion(\pocketmine\math\Vector3::zero());
        }), 5);

        return true;
    }

    public function despawnNPC(string $npcId): bool {
        if (!isset($this->spawnedNPCs[$npcId])) {
            return false;
        }

        $npc = $this->spawnedNPCs[$npcId];
        if ($npc instanceof Entity && !$npc->isClosed()) {
            $npc->flagForDespawn();
        }

        unset($this->spawnedNPCs[$npcId]);
        return true;
    }

    public function getSpawnedNPC(string $npcId): ?Entity {
        return $this->spawnedNPCs[$npcId] ?? null;
    }

    public function deleteNPC(string $npcId): bool {
        $npcs = $this->plugin->getNPCsConfig()->get("npcs", []);
        
        if (!isset($npcs[$npcId])) {
            return false;
        }

        $this->despawnNPC($npcId);

        unset($npcs[$npcId]);
        $this->plugin->getNPCsConfig()->set("npcs", $npcs);
        $this->plugin->getNPCsConfig()->save();
        
        unset($this->npcLocations[$npcId]);

        return true;
    }

    public function findNearestNPC(Player $player, float $maxDistance = 5.0): ?string {
        $playerPos = $player->getPosition();
        $playerWorld = $player->getWorld()->getFolderName();
        
        $nearestId = null;
        $nearestDistance = $maxDistance;

        foreach ($this->spawnedNPCs as $npcId => $npc) {
            if ($npc->isClosed() || !$npc->isAlive()) {
                continue;
            }

            $npcPos = $npc->getPosition();
            if ($npcPos->getWorld()->getFolderName() !== $playerWorld) {
                continue;
            }

            $distance = $playerPos->distance($npcPos);
            if ($distance < $nearestDistance) {
                $nearestDistance = $distance;
                $nearestId = $npcId;
            }
        }

        if ($nearestId === null) {
            foreach ($this->npcLocations as $npcId => $location) {
                if ($location["world"] !== $playerWorld) {
                    continue;
                }

                $distance = $playerPos->distance(new \pocketmine\world\Position(
                    $location["x"],
                    $location["y"],
                    $location["z"],
                    $player->getWorld()
                ));

                if ($distance < $nearestDistance) {
                    $nearestDistance = $distance;
                    $nearestId = $npcId;
                }
            }
        }

        return $nearestId;
    }

    public function getNPCName(string $npcId): ?string {
        $npcData = $this->plugin->getNPCsConfig()->getNested("npcs.$npcId", null);
        return $npcData["name"] ?? null;
    }

    public function setNPCName(string $npcId, string $name): bool {
        $npcs = $this->plugin->getNPCsConfig()->get("npcs", []);
        
        if (!isset($npcs[$npcId])) {
            return false;
        }

        $npcs[$npcId]["name"] = $name;
        $this->plugin->getNPCsConfig()->set("npcs", $npcs);
        $this->plugin->getNPCsConfig()->save();

        return true;
    }

    public function setNPCSkin(string $npcId, string $skinType): bool {
        $npcs = $this->plugin->getNPCsConfig()->get("npcs", []);
        
        if (!isset($npcs[$npcId])) {
            return false;
        }

        $npcs[$npcId]["skin_type"] = $skinType;
        $this->plugin->getNPCsConfig()->set("npcs", $npcs);
        $this->plugin->getNPCsConfig()->save();

        $this->spawnNPC($npcId);

        return true;
    }

    public function getAllNPCs(): array {
        return array_keys($this->plugin->getNPCsConfig()->get("npcs", []));
    }

    public function getNPCLocation(string $npcId): ?array {
        return $this->npcLocations[$npcId] ?? null;
    }

    public function npcExists(string $npcId): bool {
        return isset($this->npcLocations[$npcId]);
    }

    private function createSkin(string $skinType): Skin {
        if (str_starts_with($skinType, "player:")) {
            $playerName = substr($skinType, 7);
            $targetPlayer = $this->plugin->getServer()->getPlayerExact($playerName);
            if ($targetPlayer !== null) {
                return $targetPlayer->getSkin();
            }
            $playerData = $this->plugin->getServer()->getOfflinePlayerData($playerName);
            if ($playerData !== null) {
                try {
                    return \pocketmine\entity\Human::parseSkinNBT($playerData);
                } catch (\Exception $e) {
                }
            }
        }
        
        return new Skin("Standard_Custom", str_repeat(random_bytes(3) . "\xff", 4096));
    }

    public function saveAll(): void {
    }

    public function reloadAll(): void {
        foreach (array_keys($this->spawnedNPCs) as $npcId) {
            $this->despawnNPC($npcId);
        }

        $this->loadNPCs();
        
        $this->spawnAllNPCs();
    }

    public function spawnAllAvailableNPCs(): void {
        foreach ($this->npcLocations as $npcId => $location) {
            $world = $this->plugin->getServer()->getWorldManager()->getWorldByName($location["world"]);
            if ($world === null) {
                continue;
            }
            
            $chunkX = $location["x"] >> 4;
            $chunkZ = $location["z"] >> 4;
            if (!$world->isChunkLoaded($chunkX, $chunkZ)) {
                $world->loadChunk($chunkX, $chunkZ);
                if (!$world->isChunkLoaded($chunkX, $chunkZ)) {
                    continue;
                }
            }
            
            $spawnedNPC = $this->getSpawnedNPC($npcId);
            if ($spawnedNPC === null || $spawnedNPC->isClosed()) {
                $this->spawnNPC($npcId);
            }
        }
    }
}
