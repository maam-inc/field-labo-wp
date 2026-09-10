import PageLoaded from './_modules/wp/pageLoaded'
import LoadMore from './_modules/wp/loadmore';
import ProjectThumbSlider from './_modules/wp/projectThumbSlider';

const domContentLoaded = () => {
  console.log("[list.js]domContentLoaded")

  // slider 初期表示分
  const thumbSlider = new ProjectThumbSlider();
  thumbSlider.init();
  // slider LOAD MOREで追加された分
  document.addEventListener('archive:items-added', (event) => {
    thumbSlider.init(event.detail.container);
  });

  LoadMore.getInstance().init()
  PageLoaded.getInstance().init();
};

const loaded = () => {

};


window.addEventListener('DOMContentLoaded', domContentLoaded);
window.addEventListener('load', loaded);


