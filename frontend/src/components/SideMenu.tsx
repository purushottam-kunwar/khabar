"use client";

import { useState } from "react";
import { Dialog, DialogContent, DialogTrigger } from "@/components/ui/dialog";
import { Button } from "@/components/ui/button";
import { X } from "lucide-react";

export default function SideMenu() {
  // This is a placeholder for the comment functionality
  // In the original site, this would handle Facebook comments
  const [isOpen, setIsOpen] = useState(false);
  const [currentPost, setCurrentPost] = useState<{ title: string, slug: string } | null>(null);

  return (
    <Dialog open={isOpen} onOpenChange={setIsOpen}>
      <DialogContent className="fixed top-0 right-0 w-full h-full md:w-80 min-h-screen bg-white z-50 shadow-lg transform transition-all duration-200 ease-in-out overflow-auto p-0 m-0 max-w-full rounded-none">
        <div className="sticky top-0 bg-white z-20">
          <div className="flex flex-wrap justify-between bg-white">
            <Button
              variant="destructive"
              className="w-12 h-12 rounded-none"
              onClick={() => setIsOpen(false)}
            >
              <X className="w-6 h-6" />
            </Button>
          </div>
          {currentPost && (
            <div className="px-3 py-3 bg-gray-100">
              <h2 className="font-mukta font-semibold text-md text-gray-800">
                {currentPost.title}
              </h2>
            </div>
          )}
        </div>
        <div className="px-2 py-2 overflow-auto">
          <div className="bg-gray-50 p-4 text-center">
            <p className="text-gray-500 font-mukta">Comments functionality will appear here</p>
          </div>
        </div>
      </DialogContent>
    </Dialog>
  );
}
