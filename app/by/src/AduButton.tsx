import { ButtonHTMLAttributes, FC } from "react";

const AduButton: FC<ButtonHTMLAttributes<HTMLButtonElement>> = (props) => {
  return (
    <button
      type="submit"
      name="selecttype"
      value="Select"
      {...props}
      className={"a-btn " + props.className}
    >
      {props?.value}
    </button>
  );
};

export default AduButton;
