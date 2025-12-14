<?php

namespace TradeNPC\Listener;

use TradeNPC\TradeNPC;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerEntityInteractEvent;
use pocketmine\event\player\PlayerMoveEvent;
use pocketmine\event\entity\EntityTeleportEvent;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\EntityMotionEvent;
use pocketmine\event\world\WorldLoadEvent;
use pocketmine\entity\Entity;
use pocketmine\entity\Human;
use pocketmine\entity\Villager;
use pocketmine\entity\Zombie;

class TradeNPCListener implements Listener {

    private TradeNPC $plugin;
    private array $nearbyNPCs = [];

    public function __construct(TradeNPC $plugin) {
        $this->plugin = $plugin;
    }

    public function onEntityInteract(PlayerEntityInteractEvent $event): void {
        $player = $event->getPlayer();
        $entity = $event->getEntity();

        if ($entity instanceof Human || $entity instanceof Villager || $entity instanceof Zombie) {
            $npcId = $this->findNPCByEntity($entity, $player);
            if ($npcId !== null) {
                $event->cancel();
                $this->plugin->getUI()->openTradingWindow($player, $npcId);
            }
        }
    }

    public function onPlayerMove(PlayerMoveEvent $event): void {
        $player = $event->getPlayer();
        $maxDistance = $this->plugin->getConfig()->getNested("settings.interaction_distance", 5.0);

        $nearestNPC = $this->plugin->getNPCManager()->findNearestNPC($player, $maxDistance);
        
        if ($nearestNPC !== null) {
            if (!isset($this->nearbyNPCs[$player->getName()]) || $this->nearbyNPCs[$player->getName()] !== $nearestNPC) {
                $this->nearbyNPCs[$player->getName()] = $nearestNPC;
            }
        } else {
            unset($this->nearbyNPCs[$player->getName()]);
        }
    }

    private function findNPCByEntity(Entity $entity, $player): ?string {
        if (!($entity instanceof Human || $entity instanceof Villager || $entity instanceof Zombie)) {
            return null;
        }

        foreach ($this->plugin->getNPCManager()->getAllNPCs() as $npcId) {
            $spawnedNPC = $this->plugin->getNPCManager()->getSpawnedNPC($npcId);
            if ($spawnedNPC !== null && $spawnedNPC->getId() === $entity->getId()) {
                return $npcId;
            }
        }

        return null;
    }

    public function onEntityTeleport(EntityTeleportEvent $event): void {
        $entity = $event->getEntity();
        
        if ($entity instanceof Human || $entity instanceof Villager || $entity instanceof Zombie) {
            foreach ($this->plugin->getNPCManager()->getAllNPCs() as $npcId) {
                $spawnedNPC = $this->plugin->getNPCManager()->getSpawnedNPC($npcId);
                if ($spawnedNPC !== null && $spawnedNPC->getId() === $entity->getId()) {
                    $event->cancel();
                    return;
                }
            }
        }
    }

    public function onEntityDamage(EntityDamageEvent $event): void {
        $entity = $event->getEntity();
        
        if ($entity instanceof Human || $entity instanceof Villager || $entity instanceof Zombie) {
            foreach ($this->plugin->getNPCManager()->getAllNPCs() as $npcId) {
                $spawnedNPC = $this->plugin->getNPCManager()->getSpawnedNPC($npcId);
                if ($spawnedNPC !== null && $spawnedNPC->getId() === $entity->getId()) {
                    $event->cancel();
                    return;
                }
            }
        }
    }

    public function onEntityMotion(EntityMotionEvent $event): void {
        $entity = $event->getEntity();
        
        if ($entity instanceof Human || $entity instanceof Villager || $entity instanceof Zombie) {
            foreach ($this->plugin->getNPCManager()->getAllNPCs() as $npcId) {
                $spawnedNPC = $this->plugin->getNPCManager()->getSpawnedNPC($npcId);
                if ($spawnedNPC !== null && $spawnedNPC->getId() === $entity->getId()) {
                    $event->cancel();
                    return;
                }
            }
        }
    }

    public function onWorldLoad(WorldLoadEvent $event): void {
        $world = $event->getWorld();
        $worldName = $world->getFolderName();
        
        $this->plugin->getLogger()->info("§a[TradeNPC] Monde '$worldName' chargé, vérification des NPCs...");
        
        foreach ($this->plugin->getNPCManager()->getAllNPCs() as $npcId) {
            $location = $this->plugin->getNPCManager()->getNPCLocation($npcId);
            if ($location !== null && $location["world"] === $worldName) {
                $spawnedNPC = $this->plugin->getNPCManager()->getSpawnedNPC($npcId);
                if ($spawnedNPC === null || $spawnedNPC->isClosed()) {
                    $this->plugin->getScheduler()->scheduleDelayedTask(new \pocketmine\scheduler\ClosureTask(function() use ($npcId, $world, $worldName): void {
                        $location = $this->plugin->getNPCManager()->getNPCLocation($npcId);
                        if ($location === null) {
                            return;
                        }
                        
                        $chunkX = $location["x"] >> 4;
                        $chunkZ = $location["z"] >> 4;
                        if (!$world->isChunkLoaded($chunkX, $chunkZ)) {
                            $world->loadChunk($chunkX, $chunkZ);
                        }
                        
                        if ($this->plugin->getNPCManager()->spawnNPC($npcId)) {
                            $this->plugin->getLogger()->info("§a[TradeNPC] NPC '$npcId' spawné dans le monde '$worldName'");
                        }
                    }), 20);
                }
            }
        }
    }

}
