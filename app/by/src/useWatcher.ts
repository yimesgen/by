import { useEffect, useState } from "react";
const config = {
  attributes: true,
};
const useWatcher = (selector: string, valueSelector:string) => {
  // console.log(selector, valueSelector);
  const [ss, _] = useState(selector);
  const [vs, __] = useState(valueSelector);
  const [targetNode, setTargetNode] = useState<HTMLElement>();
  const [observer, setObserver] = useState<MutationObserver>();
  const [value, setValue] = useState<string>();
  const [title, setTitle] = useState<string>();
  useEffect(() => {
    $(document).ready(function () {
      const target = document.getElementById(ss);

      if (target) {
        setTargetNode(target);

        // Callback function to execute when mutations are observed
        const callback = function (mutationsList:{type:string, attributeName: string}[]) {
          // console.log();

          for (const mutation of mutationsList) {
            if (mutation.type === "childList") {
              // console.log("A child node has been added or removed.");
            } else if (mutation.type === "attributes") {
              if (mutation.attributeName == "title") {
                const ref:any= document.getElementById(vs);
                const refSS = document.getElementById(ss);
                const title = refSS?.getAttribute("title");
                if (title) {
                  console.log("title", title);
                  if (title) {
                    setTitle(title);
                  }
                }
                const val = ref?.value;
                if (val) {
                  //   console.log(ref);

                  setValue(val);
                }
              }
            } else if (mutation.type === "characterData") {
              // console.log("The text content was modified.");
            }
          }
        };

        // Create an observer instance linked to the callback function
        // console.log("title", target.getAttribute('title'));

        if (target?.getAttribute("title")) {
          callback([{ type: "attributes", attributeName: "title" }] );
        }
        setObserver(new MutationObserver(callback as any));

        // Start observing the target node for configured mutations
      }
    });
    return () => {
      observer?.disconnect();
    };
  }, []);
  useEffect(() => {
    if (observer && targetNode) {
      observer.observe(targetNode, config);
    }
  }, [observer, targetNode]);
  return { value, title };
};
export default useWatcher;
